// 3D viewer: an uploaded .glb model (`src`), or the native copper specimen drawn in
// code. Loaded only when a visitor asks for 3D (dynamic import), so three.js never
// costs anything on first load.
import {
    WebGLRenderer, Scene, PerspectiveCamera, PMREMGenerator, Mesh, MeshBasicMaterial,
    MeshStandardMaterial, PlaneGeometry, SphereGeometry, Color, DirectionalLight, AmbientLight,
    Vector3, Float32BufferAttribute, DoubleSide, ACESFilmicToneMapping, SRGBColorSpace, Box3, Group,
} from 'three';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';

const noise = (x, y, z) =>
    Math.sin(x * 1.7 + y * 0.3) * Math.cos(y * 1.9 - z * 0.7) * 0.5 +
    Math.sin(z * 2.3 + x * 1.1) * 0.35 +
    Math.sin((x + y + z) * 3.7) * 0.15;

function copperNugget() {
    const copper = new Color('#c8733f');
    const patina = new Color('#3f9a7c');
    const geometry = new SphereGeometry(1, 150, 112);
    const pos = geometry.attributes.position;
    const colors = [];
    const v = new Vector3();

    for (let i = 0; i < pos.count; i++) {
        v.fromBufferAttribute(pos, i).normalize();
        const r = 1
            + 0.3 * noise(v.x * 1.6, v.y * 1.6, v.z * 1.6)
            + 0.12 * noise(v.x * 4 + 5, v.y * 4, v.z * 4 - 2)
            + 0.05 * noise(v.x * 9, v.y * 9 + 1, v.z * 9);
        const t = Math.min(1, Math.max(0, (r - 0.78) / 0.35));
        const c = patina.clone().lerp(copper, t * t * (3 - 2 * t));
        colors.push(c.r, c.g, c.b);
        pos.setXYZ(i, v.x * r * 1.25, v.y * r * 0.8, v.z * r * 0.9);
    }

    geometry.setAttribute('color', new Float32BufferAttribute(colors, 3));
    geometry.computeVertexNormals();

    return new Mesh(geometry, new MeshStandardMaterial({ vertexColors: true, metalness: 0.9, roughness: 0.38 }));
}

function studioEnvironment(renderer) {
    const env = new Scene();
    const softbox = (w, h, color, k, x, y, z) => {
        const m = new Mesh(
            new PlaneGeometry(w, h),
            new MeshBasicMaterial({ color: new Color(color).multiplyScalar(k), side: DoubleSide }),
        );
        m.position.set(x, y, z);
        m.lookAt(0, 0, 0);
        env.add(m);
    };
    softbox(8, 3, '#ffffff', 3, 0, 7, 2);
    softbox(3, 5, '#cfe3ff', 1.1, -7, 1, 1);
    softbox(3, 5, '#ffd2a8', 1.8, 7, 1, -1);
    softbox(6, 2, '#ffffff', 0.8, 0, -2, -7);

    const pmrem = new PMREMGenerator(renderer);
    const texture = pmrem.fromScene(env, 0.04).texture;
    pmrem.dispose();
    return texture;
}

// Centre a loaded model and scale it to the same size as the drawn specimen.
function fit(object) {
    const box = new Box3().setFromObject(object);
    const size = box.getSize(new Vector3()).length() || 1;
    const centre = box.getCenter(new Vector3());
    object.position.sub(centre);
    const holder = new Group();
    holder.add(object);
    holder.scale.setScalar(3 / size);
    return holder;
}

/**
 * @param {HTMLElement} stage
 * @param {{ src?: string, label?: string }} options  src: a .glb to show instead of the copper
 * @returns viewer with start(), stop(), dispose() and `loaded` (a promise, rejects if the model fails)
 */
export function createSpecimenViewer(stage, { src = null, label = null } = {}) {
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const renderer = new WebGLRenderer({ antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.outputColorSpace = SRGBColorSpace;
    renderer.toneMapping = ACESFilmicToneMapping;
    renderer.domElement.className = 'absolute inset-0 size-full touch-none';
    renderer.domElement.setAttribute('aria-label', `${label ?? 'Native copper'} in 3D. Drag to turn, scroll to zoom.`);
    renderer.domElement.setAttribute('role', 'img');
    stage.appendChild(renderer.domElement);

    const scene = new Scene();
    scene.environment = studioEnvironment(renderer);
    const camera = new PerspectiveCamera(35, 1, 0.1, 100);
    camera.position.set(1.4, 1.1, 4.2);

    const controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.enablePan = false;
    controls.minDistance = 2.4;
    controls.maxDistance = 8;
    controls.autoRotate = !reduce;
    controls.autoRotateSpeed = 1.6;
    renderer.domElement.addEventListener('pointerdown', () => { controls.autoRotate = false; });

    const key = new DirectionalLight(0xffffff, 2.2);
    key.position.set(3, 4, 5);
    scene.add(key, new AmbientLight(0xffffff, 0.25));
    let loaded = Promise.resolve();
    if (src) {
        loaded = import('three/examples/jsm/loaders/GLTFLoader.js')
            .then(({ GLTFLoader }) => new GLTFLoader().loadAsync(src))
            .then((gltf) => scene.add(fit(gltf.scene)));
    } else {
        scene.add(copperNugget());
    }

    const resize = () => {
        const w = stage.clientWidth;
        const h = stage.clientHeight;
        if (!w || !h) return;
        renderer.setSize(w, h, false);
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
    };
    const resizeObserver = new ResizeObserver(resize);
    resizeObserver.observe(stage);
    resize();

    // Render only while shown, on screen and in a visible tab.
    let running = false;
    let onScreen = true;
    const loop = () => {
        if (!running || !onScreen || document.hidden) return;
        controls.update();
        renderer.render(scene, camera);
        requestAnimationFrame(loop);
    };
    const visibilityObserver = new IntersectionObserver(([e]) => {
        onScreen = e.isIntersecting;
        if (onScreen) loop();
    });
    visibilityObserver.observe(stage);
    const onVisibility = () => { if (!document.hidden) loop(); };
    document.addEventListener('visibilitychange', onVisibility);

    return {
        loaded,
        start() {
            renderer.domElement.hidden = false;
            if (!running) { running = true; loop(); }
        },
        stop() {
            running = false;
            renderer.domElement.hidden = true;
        },
        dispose() {
            running = false;
            resizeObserver.disconnect();
            visibilityObserver.disconnect();
            document.removeEventListener('visibilitychange', onVisibility);
            controls.dispose();
            renderer.dispose();
            renderer.domElement.remove();
        },
    };
}
