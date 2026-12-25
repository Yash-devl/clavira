// "Ring in the light" for real 3D pieces: a slow turntable on the maroon stage.
//
// The canvas is transparent; the maroon gradient behind it is the same CSS
// stage the photos use (.stage-bg / --stage-backdrop), so a 3D view and a photo
// sit on an identical backdrop. On top of that this adds what a photo cannot:
// studio reflections that move across the metal as it turns, a soft contact
// shadow, and a faint mirror image on the floor.
//
// Loaded with import() only when a customer opens the 3D view, so three.js
// never weighs on a page that doesn't use it.

import * as THREE from 'three';
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';

const METAL = { yellow: 0xe2bd5c, white: 0xe6e8ea, rose: 0xe0a899 };
const AUTO_SPEED = 0.35; // radians per second
const IDLE_MS = 2500; // auto-turn resumes this long after the customer lets go

export class PieceTurntable {
    constructor(canvas, { reducedMotion = false } = {}) {
        this.canvas = canvas;
        this.reducedMotion = reducedMotion;
        this.renderer = new THREE.WebGLRenderer({ canvas, alpha: true, antialias: true });
        this.renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
        this.renderer.outputColorSpace = THREE.SRGBColorSpace;
        this.renderer.toneMapping = THREE.ACESFilmicToneMapping;
        this.renderer.toneMappingExposure = 1.3;
        this.renderer.setClearColor(0x000000, 0);

        this.scene = new THREE.Scene();
        const pmrem = new THREE.PMREMGenerator(this.renderer);
        this.scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
        pmrem.dispose();

        // A warm key from above-front, like the light pool on the photos.
        const key = new THREE.DirectionalLight(0xffe2c0, 1.6);
        key.position.set(1.5, 3, 2.5);
        this.scene.add(key, new THREE.HemisphereLight(0xffeedd, 0x2e1016, 0.5));

        this.camera = new THREE.PerspectiveCamera(30, 1, 0.01, 50);
        this.camera.position.set(0, 0.5, 2.2);
        this.camera.lookAt(0, 0.1, 0);

        this.turn = new THREE.Group(); // spins
        this.scene.add(this.turn);
        this.scene.add(this.shadowPlane());

        this.yaw = 0;
        this.tilt = 0;
        this.lastInteract = -Infinity;
        this.running = false;
        this.clock = new THREE.Clock();
        this.bindPointer();
    }

    async load(piece) {
        const gltf = await new GLTFLoader().loadAsync(piece.model);
        const model = gltf.scene;

        const r = piece.rotation || [0, 0, 0];
        model.rotation.set(...r.map((d) => THREE.MathUtils.degToRad(d)));
        model.updateMatrixWorld(true);

        // Normalise: fit in a 0.8 box, centred on the turn axis, resting on the floor.
        // Height is held to 0.6, which the camera shows whole: a ring standing
        // upright is its tallest, and at 0.8 its head ran off the top.
        const box = new THREE.Box3().setFromObject(model);
        const size = box.getSize(new THREE.Vector3());
        const centre = box.getCenter(new THREE.Vector3());
        model.position.sub(new THREE.Vector3(centre.x, box.min.y, centre.z));
        const holder = new THREE.Group();
        holder.add(model);
        holder.scale.setScalar(Math.min(0.8 / Math.max(size.x, size.z, 1e-6), 0.6 / Math.max(size.y, 1e-6)));

        // CAD conversions arrive untextured and matte; give bare metal its gold.
        const gold = new THREE.MeshStandardMaterial({
            color: METAL[piece.metal] ?? METAL.yellow,
            metalness: 1,
            roughness: 0.2,
            envMapIntensity: 1.5,
        });
        holder.traverse((m) => {
            if (!m.isMesh) return;
            const mat = m.material;
            const isGem = mat && (mat.transmission > 0 || mat.transparent);
            if (!mat || (!mat.map && !isGem)) m.material = gold;
        });

        // Faint reflection: the same piece mirrored under the floor.
        const mirror = holder.clone(true);
        mirror.scale.y *= -1;
        mirror.traverse((m) => {
            if (!m.isMesh) return;
            m.material = m.material.clone();
            m.material.transparent = true;
            m.material.opacity = 0.1;
            m.material.depthWrite = false;
            m.material.side = THREE.DoubleSide;
        });

        this.turn.add(holder, mirror);
        this.render();
    }

    shadowPlane() {
        const c = document.createElement('canvas');
        c.width = c.height = 128;
        const g = c.getContext('2d');
        const grad = g.createRadialGradient(64, 64, 0, 64, 64, 64);
        grad.addColorStop(0, 'rgba(8,2,4,0.75)');
        grad.addColorStop(0.45, 'rgba(8,2,4,0.35)');
        grad.addColorStop(1, 'rgba(8,2,4,0)');
        g.fillStyle = grad;
        g.fillRect(0, 0, 128, 128);
        const plane = new THREE.Mesh(
            new THREE.PlaneGeometry(1.1, 0.45),
            new THREE.MeshBasicMaterial({ map: new THREE.CanvasTexture(c), transparent: true, depthWrite: false }),
        );
        plane.rotation.x = -Math.PI / 2;
        plane.position.y = 0.002;
        plane.renderOrder = -1;
        return plane;
    }

    bindPointer() {
        let drag = null;
        const el = this.canvas;
        this.onDown = (e) => {
            drag = { x: e.clientX, y: e.clientY, yaw: this.yaw, tilt: this.tilt };
            el.setPointerCapture?.(e.pointerId);
            this.lastInteract = performance.now();
        };
        this.onMove = (e) => {
            if (!drag) return;
            const w = el.clientWidth || 1;
            this.yaw = drag.yaw + ((e.clientX - drag.x) / w) * Math.PI * 2;
            this.tilt = THREE.MathUtils.clamp(drag.tilt + ((e.clientY - drag.y) / w) * 1.2, -0.35, 0.5);
            this.lastInteract = performance.now();
            if (!this.running) this.render();
        };
        this.onUp = () => {
            drag = null;
            this.lastInteract = performance.now();
        };
        el.addEventListener('pointerdown', this.onDown);
        el.addEventListener('pointermove', this.onMove);
        el.addEventListener('pointerup', this.onUp);
        el.addEventListener('pointercancel', this.onUp);
    }

    resize(w, h) {
        if (!w || !h) return;
        this.renderer.setSize(w, h, false);
        this.camera.aspect = w / h;
        this.camera.updateProjectionMatrix();
        this.render();
    }

    start() {
        if (this.running) return;
        this.running = true;
        this.clock.getDelta();
        const tick = () => {
            if (!this.running) return;
            const dt = Math.min(this.clock.getDelta(), 0.1);
            if (!this.reducedMotion && performance.now() - this.lastInteract > IDLE_MS) {
                this.yaw += AUTO_SPEED * dt;
                this.tilt *= 1 - Math.min(dt * 1.5, 1); // ease back to level
            }
            this.render();
            this.raf = requestAnimationFrame(tick);
        };
        this.raf = requestAnimationFrame(tick);
    }

    stop() {
        this.running = false;
        cancelAnimationFrame(this.raf);
    }

    render() {
        this.turn.rotation.set(this.tilt, this.yaw, 0);
        this.renderer.render(this.scene, this.camera);
    }

    dispose() {
        this.stop();
        const el = this.canvas;
        el.removeEventListener('pointerdown', this.onDown);
        el.removeEventListener('pointermove', this.onMove);
        el.removeEventListener('pointerup', this.onUp);
        el.removeEventListener('pointercancel', this.onUp);
        this.renderer.dispose();
    }
}
