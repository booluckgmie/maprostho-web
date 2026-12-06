<script setup lang="ts">
/**
 * Decorative fixed full-page 3D background: three glass molar crowns (the MAP logo is three crowns) in the logo's teal and green.
 * - Slow rotation, cursor parallax (mouse only), scroll-scrubbed camera via GSAP ScrollTrigger.
 * - Rendering pauses when the hero is off screen or the tab is hidden.
 * - prefers-reduced-motion: one static frame, no loop, no scrub. No WebGL: renders nothing (CSS gradient stays).
 */
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { onBeforeUnmount, onMounted, ref } from 'vue';

const host = ref<HTMLDivElement | null>(null);
let dispose: (() => void) | null = null;

onMounted(async () => {
    const el = host.value;
    if (!el) return;
    const probe = document.createElement('canvas');
    if (!(probe.getContext('webgl2') || probe.getContext('webgl'))) return;

    // three is loaded on demand so it never blocks the first paint of the page.
    const THREE = await import('three');
    const { RoomEnvironment } = await import('three/examples/jsm/environments/RoomEnvironment.js');
    if (!host.value) return; // unmounted while loading

    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const coarse = matchMedia('(pointer: coarse)').matches;
    const small = innerWidth < 768;

    const renderer = new THREE.WebGLRenderer({ antialias: !small, alpha: true, powerPreference: 'high-performance' });
    renderer.setPixelRatio(Math.min(devicePixelRatio, small ? 1.5 : 2));
    renderer.setClearColor(0x000000, 0);
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1;
    if ('transmissionResolutionScale' in renderer) (renderer as any).transmissionResolutionScale = 0.5;
    renderer.domElement.style.cssText = 'display:block;width:100%;height:100%';
    el.appendChild(renderer.domElement);

    const scene = new THREE.Scene();
    const pmrem = new THREE.PMREMGenerator(renderer);
    scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
    scene.environmentIntensity = 0.45;
    pmrem.dispose();

    const camera = new THREE.PerspectiveCamera(38, 1, 0.1, 100);

    scene.add(new THREE.AmbientLight(0xffffff, 0.25));
    const key = new THREE.DirectionalLight(0xffffff, 1.1); key.position.set(2, 4, 5); scene.add(key);
    const rimTeal = new THREE.PointLight(0x1cb3bb, 120, 30, 1.6); rimTeal.position.set(-4, 3, -3); scene.add(rimTeal);
    const rimGreen = new THREE.PointLight(0x3fb248, 90, 30, 1.6); rimGreen.position.set(4, -2, -2.5); scene.add(rimGreen);

    // ---- Molar crown: a lathe-turned body whose top is shaped into four cusps around a central fossa ----
    function crownGeometry() {
        const profile = new THREE.SplineCurve([
            new THREE.Vector2(0.0, -0.95), new THREE.Vector2(0.55, -0.92), new THREE.Vector2(0.72, -0.6),
            new THREE.Vector2(0.9, -0.1), new THREE.Vector2(0.92, 0.25), new THREE.Vector2(0.78, 0.5),
            new THREE.Vector2(0.45, 0.62), new THREE.Vector2(0.0, 0.6),
        ]).getPoints(small ? 28 : 48);
        const geo = new THREE.LatheGeometry(profile, small ? 48 : 96);
        const pos = geo.attributes.position;
        const smooth = (a: number, b: number, x: number) => { const t = Math.min(1, Math.max(0, (x - a) / (b - a))); return t * t * (3 - 2 * t); };
        for (let i = 0; i < pos.count; i++) {
            const x = pos.getX(i), y = pos.getY(i), z = pos.getZ(i);
            const w = smooth(0.1, 0.6, y);              // only the occlusal (top) part is sculpted
            if (w === 0) continue;
            const theta = Math.atan2(z, x), r = Math.hypot(x, z);
            const cusp = 0.5 + 0.5 * Math.cos(4 * theta + Math.PI / 4); // four cusps
            const rim = smooth(0.25, 0.85, r);                          // cusps live toward the rim
            pos.setY(i, y + w * (0.2 * cusp * rim - 0.12 * (1 - rim)));
        }
        geo.computeVertexNormals();
        return geo;
    }

    const geo = crownGeometry();
    // Dental porcelain: warm ivory, soft sheen, faint translucency. No transmission pass, so it is also cheaper to render.
    const porcelain = (rim: number) => new THREE.MeshPhysicalMaterial({
        color: 0xf3ede1, roughness: 0.32, metalness: 0, clearcoat: 0.55, clearcoatRoughness: 0.35,
        sheen: 0.6, sheenColor: new THREE.Color(rim), sheenRoughness: 0.5, envMapIntensity: 0.8,
    });
    const mats = [porcelain(0x1cb3bb), porcelain(0x3fb248), porcelain(0x1cb3bb)];

    const group = new THREE.Group();
    scene.add(group);
    const crowns = [
        { mesh: new THREE.Mesh(geo, mats[0]), x: -2.0, y: -0.15, s: 0.95, spin: 0.22 },
        { mesh: new THREE.Mesh(geo, mats[1]), x: 0, y: 0.2, s: 1.2, spin: -0.18 },
        { mesh: new THREE.Mesh(geo, mats[2]), x: 2.0, y: -0.15, s: 0.95, spin: 0.2 },
    ];
    crowns.forEach(c => { c.mesh.position.set(c.x, c.y, 0); c.mesh.scale.setScalar(c.s); c.mesh.rotation.x = 0.25; group.add(c.mesh); });

    // State animated by GSAP (scroll) and the pointer
    const cam = { z: 9, x: 0, y: 0, ry: 0 };
    let baseZ = 9, offsetX = 0, offsetY = 0;
    const target = { x: 0, y: 0 }, mouse = { x: 0, y: 0 };
    let scrollActive = false;

    function resize() {
        const w = el!.clientWidth || 1, h = el!.clientHeight || 1;
        renderer.setSize(w, h, false);
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
        const tanHalf = Math.tan(THREE.MathUtils.degToRad(camera.fov / 2));
        // Fit the trio (half-width ~3.4) horizontally; on wide screens shift it right so the text on the left stays clear.
        baseZ = Math.max(11, 3.9 / (tanHalf * Math.min(camera.aspect, 1.6)));
        offsetX = camera.aspect > 1.3 ? 2.1 : 0;
        offsetY = camera.aspect > 1.3 ? 0 : -5.2; // on phones, sit below the hero text
        if (!scrollActive) cam.z = baseZ;
        if (!running) drawStatic();
    }

    function applyCamera() {
        camera.position.set(cam.x + mouse.x * 0.3, cam.y - mouse.y * 0.2, cam.z);
        camera.lookAt(cam.x * 0.3, cam.y * 0.3, 0);
        group.rotation.y = cam.ry;
        group.position.set(offsetX + mouse.x * 0.2, offsetY, 0);
    }

    let tween: gsap.core.Timeline | null = null;
    let fade: gsap.core.Tween | null = null;
    function setupScroll() {
        if (reduced) return;
        gsap.registerPlugin(ScrollTrigger);
        scrollActive = true;
        cam.z = baseZ;
        const heroEnd = () => innerHeight * 0.95;
        // While the hero scrolls away: push in, drift and turn the trio...
        tween = gsap.timeline({
            defaults: { ease: 'none' },
            scrollTrigger: { trigger: document.body, start: 'top top', end: () => `+=${heroEnd()}`, scrub: 1, invalidateOnRefresh: true },
        }).to(cam, { z: () => baseZ * 0.7, x: -0.6, y: -0.2, ry: 1.0 });
        // ...and fade the scene out so the reading sections below sit on clean, solid bands.
        fade = gsap.to(el!, {
            opacity: 0, ease: 'none',
            scrollTrigger: {
                trigger: document.body, start: () => `top+=${innerHeight * 0.35} top`, end: () => `+=${innerHeight * 0.6}`, scrub: true,
                onLeave: () => { visible = false; stop(); }, onEnterBack: () => { visible = true; start(); },
            },
        });
    }

    function onPointer(e: PointerEvent) {
        target.x = (e.clientX / innerWidth) * 2 - 1;
        target.y = (e.clientY / innerHeight) * 2 - 1;
    }
    if (!coarse && !reduced) addEventListener('pointermove', onPointer, { passive: true });

    const clock = new THREE.Clock();
    let running = false, raf = 0, t = 0, visible = true;
    function frame() {
        const dt = Math.min(clock.getDelta(), 0.05);
        t += dt;
        crowns.forEach(c => { c.mesh.rotation.y += dt * c.spin; c.mesh.position.y = c.y + Math.sin(t * 0.8 + c.x) * 0.06; });
        const k = 1 - Math.pow(0.0015, dt);
        mouse.x += (target.x - mouse.x) * k;
        mouse.y += (target.y - mouse.y) * k;
        applyCamera();
        renderer.render(scene, camera);
        if (running) raf = requestAnimationFrame(frame);
    }
    function start() { if (!running && !reduced && visible && !document.hidden) { running = true; clock.getDelta(); raf = requestAnimationFrame(frame); } }
    function stop() { running = false; cancelAnimationFrame(raf); }
    function drawStatic() { applyCamera(); renderer.render(scene, camera); }

    const onVis = () => (document.hidden ? stop() : start());
    document.addEventListener('visibilitychange', onVis);
    const io = new IntersectionObserver(([e]) => { visible = e.isIntersecting; visible ? start() : stop(); }, { threshold: 0 });
    io.observe(el);
    const ro = new ResizeObserver(() => { resize(); if (scrollActive) ScrollTrigger.refresh(); });
    ro.observe(el);
    const onLost = (e: Event) => { e.preventDefault(); stop(); };
    renderer.domElement.addEventListener('webglcontextlost', onLost);

    crowns.forEach((c, i) => { c.mesh.rotation.y = i * 0.9; });
    if (reduced) { el.style.position = 'absolute'; el.style.height = '100svh'; }
    resize();
    if (reduced) drawStatic();
    else { setupScroll(); start(); }

    dispose = () => {
        stop();
        io.disconnect(); ro.disconnect();
        document.removeEventListener('visibilitychange', onVis);
        removeEventListener('pointermove', onPointer);
        renderer.domElement.removeEventListener('webglcontextlost', onLost);
        tween?.scrollTrigger?.kill(); tween?.kill(); fade?.scrollTrigger?.kill(); fade?.kill();
        geo.dispose(); mats.forEach(m => m.dispose());
        renderer.dispose();
        renderer.domElement.remove();
    };
});

onBeforeUnmount(() => dispose?.());
</script>

<template>
    <div ref="host" class="pointer-events-none fixed inset-0 z-0" aria-hidden="true" />
</template>
