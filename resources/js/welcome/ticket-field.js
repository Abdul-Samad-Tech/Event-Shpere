import {
    BufferGeometry,
    CanvasTexture,
    Float32BufferAttribute,
    Group,
    Mesh,
    MeshBasicMaterial,
    PerspectiveCamera,
    PlaneGeometry,
    Points,
    PointsMaterial,
    Scene,
    SRGBColorSpace,
    WebGLRenderer,
} from 'three';

const TICKET_COUNT = 5;
const PARTICLE_COUNT = 42;

const ticketTexture = () => {
    const canvas = document.createElement('canvas');
    canvas.width = 256;
    canvas.height = 144;
    const context = canvas.getContext('2d');

    if (!context) {
        return null;
    }

    context.fillStyle = '#0b3d4a';
    context.fillRect(8, 8, 240, 128);
    context.fillStyle = '#e85d4c';
    context.fillRect(8, 8, 240, 8);
    context.fillStyle = '#f8fafc';
    context.font = '600 28px Fraunces, serif';
    context.fillText('ADMIT', 28, 62);
    context.fillStyle = '#99f6e4';
    context.font = '500 14px "DM Sans", sans-serif';
    context.fillText('EVENTSPHERE', 28, 92);
    context.strokeStyle = 'rgba(255,255,255,0.35)';
    context.setLineDash([4, 6]);
    context.beginPath();
    context.moveTo(188, 28);
    context.lineTo(188, 116);
    context.stroke();

    const texture = new CanvasTexture(canvas);
    texture.colorSpace = SRGBColorSpace;

    return texture;
};

export const mountTicketField = (canvas) => {
    const renderer = new WebGLRenderer({
        canvas,
        alpha: true,
        antialias: false,
        powerPreference: 'low-power',
    });
    renderer.setClearColor(0x000000, 0);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.25));

    const scene = new Scene();
    const camera = new PerspectiveCamera(32, 1, 0.1, 40);
    camera.position.set(0, 0, 8);

    const texture = ticketTexture();
    const material = new MeshBasicMaterial({
        map: texture ?? undefined,
        color: texture ? '#ffffff' : '#0b3d4a',
        transparent: true,
    });
    const geometry = new PlaneGeometry(1.65, 0.92);
    const group = new Group();
    const tickets = [];
    const bases = [];

    for (let index = 0; index < TICKET_COUNT; index += 1) {
        const mesh = new Mesh(geometry, material);
        const column = index % 3;
        const row = Math.floor(index / 3);
        mesh.position.set(1.15 + column * 0.95, 0.85 - row * 1.25, -index * 0.28);
        mesh.rotation.z = (index - 2) * 0.06;
        group.add(mesh);
        tickets.push(mesh);
        bases.push(mesh.position.y);
    }

    const positions = new Float32Array(PARTICLE_COUNT * 3);
    for (let index = 0; index < PARTICLE_COUNT; index += 1) {
        positions[index * 3] = (Math.random() - 0.25) * 8;
        positions[index * 3 + 1] = (Math.random() - 0.5) * 4.5;
        positions[index * 3 + 2] = (Math.random() - 0.5) * 3;
    }

    const pointsGeometry = new BufferGeometry();
    pointsGeometry.setAttribute('position', new Float32BufferAttribute(positions, 3));
    const points = new Points(
        pointsGeometry,
        new PointsMaterial({
            color: '#e85d4c',
            size: 0.04,
            transparent: true,
            opacity: 0.8,
            depthWrite: false,
        }),
    );

    scene.add(group);
    scene.add(points);

    let frame = 0;
    let running = true;

    const resize = () => {
        const width = canvas.clientWidth;
        const height = canvas.clientHeight;
        if (width < 2 || height < 2) {
            return;
        }

        camera.aspect = width / height;
        camera.updateProjectionMatrix();
        renderer.setSize(width, height, false);
    };

    const loop = (now) => {
        if (!running) {
            return;
        }

        frame = window.requestAnimationFrame(loop);
        const time = now * 0.001;
        group.rotation.y = Math.sin(time * 0.22) * 0.16;

        for (let index = 0; index < tickets.length; index += 1) {
            tickets[index].position.y = bases[index] + Math.sin(time * 0.65 + index) * 0.1;
        }

        renderer.render(scene, camera);
    };

    const setRunning = (next) => {
        if (next === running) {
            return;
        }

        running = next;
        if (running) {
            frame = window.requestAnimationFrame(loop);
        } else {
            window.cancelAnimationFrame(frame);
        }
    };

    const onVisibility = () => {
        setRunning(!document.hidden && canvas.isConnected);
    };

    const view = new IntersectionObserver((entries) => {
        const visible = entries.some((entry) => entry.isIntersecting);
        setRunning(visible && !document.hidden);
    });

    resize();
    const resizeObserver = new ResizeObserver(resize);
    resizeObserver.observe(canvas);
    view.observe(canvas);
    document.addEventListener('visibilitychange', onVisibility);
    canvas.style.opacity = '1';
    frame = window.requestAnimationFrame(loop);

    return () => {
        setRunning(false);
        resizeObserver.disconnect();
        view.disconnect();
        document.removeEventListener('visibilitychange', onVisibility);
        geometry.dispose();
        material.dispose();
        texture?.dispose();
        pointsGeometry.dispose();
        points.material.dispose();
        renderer.dispose();
    };
};
