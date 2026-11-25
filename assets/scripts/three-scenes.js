/**
 * Scènes 3D interactives Three.js issues de la refonte Figma Make
 * - TorusScene : sculpture 3D interactive réactive au pointeur
 * - BackgroundScene : formes géométriques flottantes avec parallaxe au défilement
 */

export async function initTorusScene(containerId = 'torusCanvas') {
    const mount = document.getElementById(containerId);
    if (!mount) return;

    try {
        const THREE = await import('https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.module.js');
        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(32, 1, 0.1, 100);
        camera.position.set(0, 0, 7.5);

        const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        renderer.outputColorSpace = THREE.SRGBColorSpace;
        renderer.toneMapping = THREE.ACESFilmicToneMapping;
        renderer.toneMappingExposure = 1.1;
        mount.appendChild(renderer.domElement);

        const group = new THREE.Group();
        group.rotation.set(-0.25, 0.3, -0.2);
        group.scale.setScalar(0.74);
        scene.add(group);

        const knot = new THREE.Mesh(
            new THREE.TorusKnotGeometry(1.55, 0.42, 220, 32, 2, 3),
            new THREE.MeshPhysicalMaterial({
                color: '#6258d8',
                metalness: 0.08,
                roughness: 0.26,
                clearcoat: 0.8,
                clearcoatRoughness: 0.2,
            })
        );
        group.add(knot);

        const orbit = new THREE.Mesh(
            new THREE.TorusGeometry(2.1, 0.035, 12, 160),
            new THREE.MeshBasicMaterial({ color: '#e56f51' })
        );
        orbit.rotation.set(1.1, 0.4, 0.35);
        group.add(orbit);

        const ambient = new THREE.HemisphereLight('#fffaf0', '#34305f', 2.8);
        const key = new THREE.DirectionalLight('#ffffff', 5);
        key.position.set(4, 4, 6);
        const rim = new THREE.PointLight('#ff8c70', 18, 10);
        rim.position.set(-3, -1, 3);
        scene.add(ambient, key, rim);

        let pointerX = 0;
        let pointerY = 0;

        const resize = () => {
            const { width, height } = mount.getBoundingClientRect();
            if (width === 0 || height === 0) return;
            renderer.setSize(width, height, false);
            camera.aspect = width / Math.max(height, 1);
            camera.updateProjectionMatrix();
        };

        const handlePointer = (event) => {
            const bounds = mount.getBoundingClientRect();
            pointerX = ((event.clientX - bounds.left) / bounds.width - 0.5) * 0.5;
            pointerY = ((event.clientY - bounds.top) / bounds.height - 0.5) * 0.35;
        };

        const animate = () => {
            requestAnimationFrame(animate);
            group.rotation.y += 0.0022;
            group.rotation.x += (pointerY - group.rotation.x - 0.25) * 0.025;
            group.rotation.z += (pointerX - group.rotation.z - 0.2) * 0.025;
            renderer.render(scene, camera);
        };

        resize();
        animate();
        const observer = new ResizeObserver(resize);
        observer.observe(mount);
        mount.addEventListener('pointermove', handlePointer);
    } catch (e) {
        console.warn('TorusScene could not be initialized:', e);
    }
}

export async function initBackgroundScene(containerId = 'bgScene') {
    const mount = document.getElementById(containerId);
    if (!mount) return;

    try {
        const THREE = await import('https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.module.js');
        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(38, 1, 0.1, 100);
        camera.position.z = 10;

        const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 1.5));
        renderer.outputColorSpace = THREE.SRGBColorSpace;
        renderer.toneMapping = THREE.ACESFilmicToneMapping;
        renderer.setClearColor(0x000000, 0);
        mount.appendChild(renderer.domElement);

        const materials = [
            new THREE.MeshPhysicalMaterial({
                color: '#675ad9',
                transparent: true,
                opacity: 0.16,
                roughness: 0.5,
                metalness: 0.04,
            }),
            new THREE.MeshPhysicalMaterial({
                color: '#e36f53',
                transparent: true,
                opacity: 0.12,
                roughness: 0.55,
            }),
            new THREE.MeshBasicMaterial({
                color: '#675ad9',
                transparent: true,
                opacity: 0.14,
                wireframe: true,
            }),
        ];
        const geometries = [
            new THREE.IcosahedronGeometry(0.8, 1),
            new THREE.OctahedronGeometry(0.68, 0),
            new THREE.TorusGeometry(0.72, 0.16, 16, 80),
        ];
        const shapes = [
            new THREE.Mesh(geometries[0], materials[0]),
            new THREE.Mesh(geometries[1], materials[1]),
            new THREE.Mesh(geometries[2], materials[2]),
            new THREE.Mesh(geometries[0], materials[2]),
        ];
        const layout = [
            { x: -4.4, y: 2.8, scale: 1.2, speed: 0.0012 },
            { x: 4.7, y: 0.9, scale: 0.72, speed: 0.0017 },
            { x: -4.8, y: -2.9, scale: 0.85, speed: 0.0014 },
            { x: 4.3, y: -3.4, scale: 0.55, speed: 0.0019 },
        ];

        shapes.forEach((shape, index) => {
            const item = layout[index];
            shape.position.set(item.x, item.y, index % 2 === 0 ? -0.5 : 0);
            shape.scale.setScalar(item.scale);
            shape.rotation.set(index * 0.4, index * 0.7, index * 0.2);
            scene.add(shape);
        });

        const light = new THREE.DirectionalLight('#fffaf4', 4);
        light.position.set(3, 4, 6);
        scene.add(new THREE.HemisphereLight('#ffffff', '#7770b9', 2.2), light);

        let scrollY = window.scrollY;
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        const handleScroll = () => {
            scrollY = window.scrollY;
        };

        const resize = () => {
            renderer.setSize(window.innerWidth, window.innerHeight, false);
            camera.aspect = window.innerWidth / Math.max(window.innerHeight, 1);
            camera.updateProjectionMatrix();
            shapes.forEach((shape, index) => {
                const originalX = layout[index].x;
                shape.position.x =
                    window.innerWidth < 700 ? Math.sign(originalX) * (1.7 + index * 0.12) : originalX;
            });
        };

        const animate = () => {
            requestAnimationFrame(animate);
            shapes.forEach((shape, index) => {
                const item = layout[index];
                const travel = (scrollY * item.speed) % 8;
                shape.position.y = ((item.y + travel + 4) % 8) - 4;
                if (!reduceMotion) {
                    shape.rotation.x += 0.0007 + index * 0.0002;
                    shape.rotation.y += 0.001 + index * 0.00015;
                }
            });
            renderer.render(scene, camera);
        };

        resize();
        animate();
        window.addEventListener('resize', resize);
        window.addEventListener('scroll', handleScroll, { passive: true });
    } catch (e) {
        console.warn('BackgroundScene could not be initialized:', e);
    }
}
