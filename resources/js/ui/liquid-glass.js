const SVG_NS = 'http://www.w3.org/2000/svg';
const FILTER_ID = 'es-liquid-filter';
const MAX_LIQUID = 3;

const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const lowEndDevice = () => {
    const memory = navigator.deviceMemory;
    const cores = navigator.hardwareConcurrency;
    const saveData = navigator.connection && navigator.connection.saveData;

    if (saveData) {
        return true;
    }

    if (typeof memory === 'number' && memory < 4) {
        return true;
    }

    if (typeof cores === 'number' && cores < 4) {
        return true;
    }

    return false;
};

const chromiumBrowser = () => {
    const chrome = window.chrome;

    return typeof chrome === 'object' && chrome !== null;
};

const backdropUrlSupported = () => {
    const value = `url("#${FILTER_ID}")`;

    return CSS.supports('backdrop-filter', value) || CSS.supports('-webkit-backdrop-filter', value);
};

const blockReason = () => {
    if (reducedMotion()) {
        return 'reduced-motion';
    }

    if (lowEndDevice()) {
        return 'low-end';
    }

    if (!chromiumBrowser()) {
        return 'browser';
    }

    if (!backdropUrlSupported()) {
        return 'backdrop';
    }

    return '';
};

const element = (name) => document.createElementNS(SVG_NS, name);

const ensureFilter = () => {
    if (document.getElementById(FILTER_ID)) {
        return;
    }

    const svg = element('svg');
    svg.setAttribute('class', 'es-liquid-svg');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('focusable', 'false');

    const filter = element('filter');
    filter.setAttribute('id', FILTER_ID);
    filter.setAttribute('x', '-20%');
    filter.setAttribute('y', '-20%');
    filter.setAttribute('width', '140%');
    filter.setAttribute('height', '140%');
    filter.setAttribute('color-interpolation-filters', 'sRGB');

    const turbulence = element('feTurbulence');
    turbulence.setAttribute('type', 'fractalNoise');
    turbulence.setAttribute('baseFrequency', '0.012 0.018');
    turbulence.setAttribute('numOctaves', '2');
    turbulence.setAttribute('seed', '4');
    turbulence.setAttribute('result', 'noise');

    const displace = element('feDisplacementMap');
    displace.setAttribute('in', 'SourceGraphic');
    displace.setAttribute('in2', 'noise');
    displace.setAttribute('scale', '16');
    displace.setAttribute('xChannelSelector', 'R');
    displace.setAttribute('yChannelSelector', 'G');
    displace.setAttribute('result', 'warp');

    const lighting = element('feSpecularLighting');
    lighting.setAttribute('in', 'noise');
    lighting.setAttribute('surfaceScale', '3');
    lighting.setAttribute('specularConstant', '0.7');
    lighting.setAttribute('specularExponent', '20');
    lighting.setAttribute('lighting-color', '#ffffff');
    lighting.setAttribute('result', 'shine');

    const light = element('feDistantLight');
    light.setAttribute('azimuth', '220');
    light.setAttribute('elevation', '35');
    lighting.appendChild(light);

    const composite = element('feComposite');
    composite.setAttribute('in', 'shine');
    composite.setAttribute('in2', 'warp');
    composite.setAttribute('operator', 'arithmetic');
    composite.setAttribute('k1', '0');
    composite.setAttribute('k2', '1');
    composite.setAttribute('k3', '0.35');
    composite.setAttribute('k4', '0');

    filter.append(turbulence, displace, lighting, composite);
    const defs = element('defs');
    defs.appendChild(filter);
    svg.appendChild(defs);
    document.body.prepend(svg);
};

const onScreen = (node) => {
    const style = getComputedStyle(node);

    return style.display !== 'none' && style.visibility !== 'hidden' && node.getClientRects().length > 0;
};

export const mountLiquidGlass = (root = document) => {
    const nodes = [...root.querySelectorAll('[data-liquid]')];

    nodes.forEach((node) => node.classList.remove('is-liquid'));

    const reason = blockReason();

    if (reason !== '') {
        return { enabled: false, count: 0, reason };
    }

    ensureFilter();

    const rank = (node) => {
        const kind = node.getAttribute('data-liquid');

        if (kind === 'hero') {
            return 0;
        }

        if (kind === 'tab') {
            return 1;
        }

        if (kind === 'pass') {
            return 2;
        }

        return 3;
    };

    const chosen = nodes.filter(onScreen).sort((a, b) => rank(a) - rank(b)).slice(0, MAX_LIQUID);

    chosen.forEach((node) => node.classList.add('is-liquid'));

    return { enabled: true, count: chosen.length, reason: 'on' };
};

export const bootLiquidGlass = () => {
    const start = () => mountLiquidGlass();

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start, { once: true });
    } else {
        start();
    }

    document.addEventListener('livewire:navigated', start);
    window.matchMedia('(prefers-reduced-motion: reduce)').addEventListener('change', start);

    let resizeFrame = 0;
    window.addEventListener('resize', () => {
        cancelAnimationFrame(resizeFrame);
        resizeFrame = requestAnimationFrame(start);
    });
};
