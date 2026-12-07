import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import {
    BoxGeometry,
    Color,
    AmbientLight,
    DirectionalLight,
    InstancedMesh,
    Mesh,
    MeshStandardMaterial,
    Object3D,
    PerspectiveCamera,
    Raycaster,
    Scene,
    Vector2,
    WebGLRenderer,
} from 'three';
import {
    VENUE_COLOR_EMPTY,
    VENUE_COLOR_FLOOR,
    VENUE_ZONE_FOYER,
    VENUE_ZONE_SEATING,
    VENUE_ZONE_STAGE,
    heatColor,
    occupiedColor,
} from './venue.constant.js';

const PLAN = 10;

const zoneFrame = (zone) => {
    const width = (zone.width / 100) * PLAN;
    const depth = (zone.height / 100) * PLAN;

    return {
        x: (zone.x / 100) * PLAN - PLAN / 2 + width / 2,
        z: (zone.y / 100) * PLAN - PLAN / 2 + depth / 2,
        width,
        depth,
    };
};

const zoneHeight = (id) => {
    if (id === VENUE_ZONE_STAGE) {
        return 0.7;
    }

    if (id === VENUE_ZONE_SEATING) {
        return 0.12;
    }

    if (id === VENUE_ZONE_FOYER) {
        return 0.28;
    }

    return 0.2;
};

/**
 * @param {HTMLCanvasElement} canvas
 * @param {{ layout: () => import('./venue-layout.type.js').VenueLayoutView, onHover: Function, onZone: Function }} api
 */
export const mountVenueScene = (canvas, api) => {
    const scene = new Scene();
    scene.background = new Color(VENUE_COLOR_FLOOR);
    const camera = new PerspectiveCamera(48, 1, 0.1, 80);
    camera.position.set(5.2, 5.4, 6.4);
    const renderer = new WebGLRenderer({ canvas, antialias: true, alpha: false });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    const controls = new OrbitControls(camera, canvas);
    controls.enableDamping = true;
    controls.dampingFactor = 0.08;
    controls.enablePan = false;
    controls.target.set(0, 0.15, 0.2);
    controls.minDistance = 4.5;
    controls.maxDistance = 16;
    controls.maxPolarAngle = Math.PI / 2.05;
    controls.update();

    scene.add(new AmbientLight(0xf8fafc, 0.42));
    scene.add(new DirectionalLight(0xfff7ed, 0.85).translateX(4).translateY(8).translateZ(3));
    const fill = new DirectionalLight(0x99f6e4, 0.35);
    fill.position.set(-4, 3, -2);
    scene.add(fill);

    const raycaster = new Raycaster();
    const pointer = new Vector2();
    const color = new Color();
    const dummy = new Object3D();
    const zones = new Map();
    let seats = null;
    let seatCols = 0;
    let dragging = false;
    let downX = 0;
    let downY = 0;

    const resize = () => {
        const width = canvas.clientWidth || 640;
        const height = canvas.clientHeight || 320;
        camera.aspect = width / Math.max(height, 1);
        camera.updateProjectionMatrix();
        renderer.setSize(width, height, false);
    };

    const paintZones = (layout) => {
        layout.zones.forEach((zone) => {
            const mesh = zones.get(zone.id);

            if (!mesh) {
                return;
            }

            mesh.material.color.setHex(heatColor(zone.heat));
            mesh.userData.heat = zone.heat;
            mesh.userData.label = zone.label;
        });
    };

    const paintSeats = (layout) => {
        if (!seats?.instanceColor) {
            return;
        }

        const seating = layout.zones.find((zone) => zone.id === VENUE_ZONE_SEATING);
        const filledColor = occupiedColor(seating?.heat ?? 0);
        const count = Math.min(seats.count, layout.capacity);

        for (let index = 0; index < count; index += 1) {
            color.setHex(index < layout.filledSeats ? filledColor : VENUE_COLOR_EMPTY);
            seats.setColorAt(index, color);
        }

        seats.instanceColor.needsUpdate = true;
    };

    const build = (layout) => {
        zones.forEach((mesh) => {
            scene.remove(mesh);
            mesh.geometry.dispose();
            mesh.material.dispose();
        });
        zones.clear();

        if (seats) {
            scene.remove(seats);
            seats.geometry.dispose();
            seats.material.dispose();
            seats = null;
        }

        layout.zones.forEach((zone) => {
            const frame = zoneFrame(zone);
            const height = zoneHeight(zone.id);
            const mesh = new Mesh(
                new BoxGeometry(frame.width, height, frame.depth),
                new MeshStandardMaterial({ color: heatColor(zone.heat), roughness: 0.72 }),
            );
            mesh.position.set(frame.x, height / 2, frame.z);
            mesh.userData = { kind: 'zone', id: zone.id, label: zone.label, heat: zone.heat };
            scene.add(mesh);
            zones.set(zone.id, mesh);
        });

        const seating = layout.zones.find((zone) => zone.id === VENUE_ZONE_SEATING);

        if (!seating) {
            return;
        }

        const frame = zoneFrame(seating);
        const cols = Math.max(layout.cols, 1);
        const rows = Math.max(layout.rows, 1);
        const count = Math.max(layout.capacity, 1);
        seatCols = cols;
        const geometry = new BoxGeometry(
            Math.max(0.08, (frame.width / cols) * 0.55),
            0.28,
            Math.max(0.08, (frame.depth / rows) * 0.5),
        );
        seats = new InstancedMesh(geometry, new MeshStandardMaterial({ roughness: 0.55 }), count);
        seats.userData = { kind: 'seat' };
        let index = 0;

        for (let row = 0; row < rows && index < count; row += 1) {
            for (let col = 0; col < cols && index < count; col += 1) {
                dummy.position.set(
                    frame.x - frame.width / 2 + ((col + 0.5) * frame.width) / cols,
                    zoneHeight(VENUE_ZONE_SEATING) + 0.16,
                    frame.z - frame.depth / 2 + ((row + 0.5) * frame.depth) / rows,
                );
                dummy.updateMatrix();
                seats.setMatrixAt(index, dummy.matrix);
                index += 1;
            }
        }

        seats.instanceMatrix.needsUpdate = true;
        scene.add(seats);
        paintSeats(layout);
    };

    const pick = (event) => {
        const rect = canvas.getBoundingClientRect();

        if (rect.width === 0 || rect.height === 0) {
            return null;
        }

        pointer.x = ((event.clientX - rect.left) / rect.width) * 2 - 1;
        pointer.y = -((event.clientY - rect.top) / rect.height) * 2 + 1;
        raycaster.setFromCamera(pointer, camera);
        const hit = raycaster.intersectObjects(scene.children, false)[0];

        if (!hit) {
            return null;
        }

        if (hit.object === seats && hit.instanceId !== undefined) {
            const layout = api.layout();

            return {
                kind: 'seat',
                row: Math.floor(hit.instanceId / seatCols) + 1,
                col: (hit.instanceId % seatCols) + 1,
                filled: hit.instanceId < layout.filledSeats,
            };
        }

        if (hit.object.userData.kind === 'zone') {
            return hit.object.userData;
        }

        return null;
    };

    const onMove = (event) => {
        if (dragging) {
            return;
        }

        api.onHover(pick(event), event.clientX, event.clientY);
    };

    const onLeave = () => api.onHover(null, 0, 0);

    const onDown = (event) => {
        downX = event.clientX;
        downY = event.clientY;
    };

    const onUp = (event) => {
        if (Math.hypot(event.clientX - downX, event.clientY - downY) > 8) {
            return;
        }

        const hit = pick(event);

        if (hit?.kind === 'zone') {
            api.onZone(hit.id);
        }
    };

    const observer = new ResizeObserver(resize);
    observer.observe(canvas);
    canvas.addEventListener('pointermove', onMove);
    canvas.addEventListener('pointerleave', onLeave);
    canvas.addEventListener('pointerdown', onDown);
    canvas.addEventListener('pointerup', onUp);
    controls.addEventListener('start', () => {
        dragging = true;
        api.onHover(null, 0, 0);
    });
    controls.addEventListener('end', () => {
        dragging = false;
    });
    resize();
    build(api.layout());
    renderer.setAnimationLoop(() => {
        controls.update();
        renderer.render(scene, camera);
    });

    return {
        update(layout) {
            const sameGrid = seats && seats.count === layout.capacity;

            if (!sameGrid) {
                build(layout);

                return;
            }

            paintZones(layout);
            paintSeats(layout);
        },
        destroy() {
            renderer.setAnimationLoop(null);
            observer.disconnect();
            canvas.removeEventListener('pointermove', onMove);
            canvas.removeEventListener('pointerleave', onLeave);
            canvas.removeEventListener('pointerdown', onDown);
            canvas.removeEventListener('pointerup', onUp);
            controls.dispose();
            zones.forEach((mesh) => {
                mesh.geometry.dispose();
                mesh.material.dispose();
            });
            seats?.geometry.dispose();
            seats?.material.dispose();
            renderer.dispose();
        },
    };
};
