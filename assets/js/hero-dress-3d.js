/**
 * Thread & Tale - Ultra-Realistic 3D Interactive Fashion Model Showcase
 * Renders the exact real Indian model wearing traditional Kurti & Leggings/Salwar
 * in an interactive curved 3D gallery stage with 24K gold gilded frame, obsidian base,
 * depth parallax, lighting reflections, and 360° interactive rotation.
 */

(function() {
    'use strict';

    function initRealModelShowcase() {
        const canvas = document.getElementById('heroDressCanvas');
        if (!canvas || typeof THREE === 'undefined') return;

        const container = canvas.parentElement;
        let width = container.clientWidth || 540;
        let height = container.clientHeight || 520;

        // 1. Scene & Camera Setup
        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(40, width / height, 0.1, 100);
        camera.position.set(0, 0, 5.2);

        // 2. High-Fidelity WebGL Renderer
        const renderer = new THREE.WebGLRenderer({
            canvas: canvas,
            alpha: true,
            antialias: true,
            powerPreference: 'high-performance'
        });
        renderer.setSize(width, height);
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        renderer.toneMapping = THREE.ACESFilmicToneMapping;
        renderer.toneMappingExposure = 1.1;

        // 3. Luxury Studio Lighting
        const ambientLight = new THREE.AmbientLight(0xfff5ea, 1.4);
        scene.add(ambientLight);

        // Warm Key Spotlight
        const keyLight = new THREE.SpotLight(0xFFE5C0, 3.5, 18, Math.PI / 4, 0.35, 1);
        keyLight.position.set(3, 4, 4.5);
        scene.add(keyLight);

        // Golden Rim Light (accents the frame and model edges)
        const rimLight = new THREE.DirectionalLight(0xD5B16A, 3.2);
        rimLight.position.set(-3.5, 3.5, -2.5);
        scene.add(rimLight);

        // Dynamic Moving Specular Highlight
        const movingLight = new THREE.PointLight(0xFFFFFF, 1.2, 8);
        movingLight.position.set(0, 1.5, 3.2);
        scene.add(movingLight);

        // 4. Materials
        const goldMaterial = new THREE.MeshStandardMaterial({
            color: 0xD4AF37,
            metalness: 0.92,
            roughness: 0.18
        });

        const obsidianMaterial = new THREE.MeshStandardMaterial({
            color: 0x120E0B,
            metalness: 0.85,
            roughness: 0.2
        });

        const velvetBackMaterial = new THREE.MeshStandardMaterial({
            color: 0x1A1410,
            roughness: 0.7,
            metalness: 0.2,
            side: THREE.BackSide
        });

        // 5. Build 3D Stage Group
        const stageGroup = new THREE.Group();
        stageGroup.position.set(0, -0.15, 0);
        scene.add(stageGroup);

        // A. Stepped Luxury Obsidian & Gold Turntable Base
        const baseBottomGeo = new THREE.CylinderGeometry(1.65, 1.75, 0.14, 64);
        const baseBottom = new THREE.Mesh(baseBottomGeo, obsidianMaterial);
        baseBottom.position.y = -1.95;
        stageGroup.add(baseBottom);

        const baseRimGeo = new THREE.TorusGeometry(1.7, 0.035, 16, 64);
        const baseRim = new THREE.Mesh(baseRimGeo, goldMaterial);
        baseRim.rotation.x = Math.PI / 2;
        baseRim.position.y = -1.88;
        stageGroup.add(baseRim);

        const baseTopGeo = new THREE.CylinderGeometry(1.45, 1.45, 0.08, 64);
        const baseTop = new THREE.Mesh(baseTopGeo, goldMaterial);
        baseTop.position.y = -1.84;
        stageGroup.add(baseTop);

        // Stand Column
        const standCol = new THREE.Mesh(new THREE.CylinderGeometry(0.045, 0.055, 0.45, 24), goldMaterial);
        standCol.position.y = -1.6;
        stageGroup.add(standCol);

        // B. Architectural Curved 3D Tapestry Frame & Canvas
        const canvasWidth = 2.45;
        const canvasHeight = 3.25;

        // Curved Geometry (gives realistic 3D depth and fabric drape curvature)
        const canvasGeo = new THREE.PlaneGeometry(canvasWidth, canvasHeight, 48, 24);
        const posAttr = canvasGeo.attributes.position;
        for (let i = 0; i < posAttr.count; i++) {
            const x = posAttr.getX(i);
            const normalizedX = x / (canvasWidth * 0.5);
            // Parabolic curve: center bulges forward, edges curve back into gold pillars
            const z = (1 - normalizedX * normalizedX) * 0.16;
            posAttr.setZ(i, z);
        }
        canvasGeo.computeVertexNormals();

        // High-Resolution Texture Loader for the Real Model Image
        const textureLoader = new THREE.TextureLoader();
        const modelTexture = textureLoader.load('assets/images/model_maroon_suit.jpg');
        modelTexture.generateMipmaps = true;
        modelTexture.minFilter = THREE.LinearMipmapLinearFilter;

        const canvasMaterial = new THREE.MeshStandardMaterial({
            map: modelTexture,
            roughness: 0.32,
            metalness: 0.12,
            side: THREE.FrontSide
        });

        const canvasMesh = new THREE.Mesh(canvasGeo, canvasMaterial);
        canvasMesh.position.set(0, 0.1, 0.02);
        stageGroup.add(canvasMesh);

        // Velvet Backing
        const backMesh = new THREE.Mesh(canvasGeo.clone(), velvetBackMaterial);
        backMesh.position.set(0, 0.1, 0.015);
        stageGroup.add(backMesh);

        // C. Gold Gilded Frame & Pillars
        const pillarGeo = new THREE.CylinderGeometry(0.04, 0.04, canvasHeight + 0.2, 24);
        const pillarL = new THREE.Mesh(pillarGeo, goldMaterial);
        pillarL.position.set(-canvasWidth * 0.5 - 0.02, 0.1, -0.05);
        stageGroup.add(pillarL);

        const pillarR = new THREE.Mesh(pillarGeo, goldMaterial);
        pillarR.position.set(canvasWidth * 0.5 + 0.02, 0.1, -0.05);
        stageGroup.add(pillarR);

        // Gold Finials on Top
        const finialL = new THREE.Mesh(new THREE.SphereGeometry(0.08, 24, 24), goldMaterial);
        finialL.position.set(-canvasWidth * 0.5 - 0.02, 0.1 + canvasHeight * 0.5 + 0.1, -0.05);
        stageGroup.add(finialL);

        const finialR = new THREE.Mesh(new THREE.SphereGeometry(0.08, 24, 24), goldMaterial);
        finialR.position.set(canvasWidth * 0.5 + 0.02, 0.1 + canvasHeight * 0.5 + 0.1, -0.05);
        stageGroup.add(finialR);

        // Top Arch Crown
        const topArchGeo = new THREE.TorusGeometry(canvasWidth * 0.5 + 0.02, 0.032, 16, 48, Math.PI);
        const topArch = new THREE.Mesh(topArchGeo, goldMaterial);
        topArch.position.set(0, 0.1 + canvasHeight * 0.5 + 0.08, -0.05);
        stageGroup.add(topArch);

        // Arch Crown Centerpiece
        const crownJewel = new THREE.Mesh(new THREE.SphereGeometry(0.1, 24, 24), goldMaterial);
        crownJewel.position.set(0, 0.1 + canvasHeight * 0.5 + canvasWidth * 0.5 + 0.1, -0.05);
        stageGroup.add(crownJewel);

        // D. Floating Golden Sparkle Dust Particles
        const particleCount = 75;
        const particleGeo = new THREE.BufferGeometry();
        const particlePos = new Float32Array(particleCount * 3);
        for (let i = 0; i < particleCount; i++) {
            particlePos[i * 3] = (Math.random() - 0.5) * 4.5;
            particlePos[i * 3 + 1] = (Math.random() - 0.5) * 4.5;
            particlePos[i * 3 + 2] = (Math.random() - 0.5) * 4.5;
        }
        particleGeo.setAttribute('position', new THREE.BufferAttribute(particlePos, 3));
        const particles = new THREE.Points(particleGeo, new THREE.PointsMaterial({
            color: 0xD4AF37,
            size: 0.038,
            transparent: true,
            opacity: 0.8
        }));
        scene.add(particles);

        // 6. Interactive Drag & 360° Rotation Controls
        let isDragging = false;
        let prevMousePos = { x: 0, y: 0 };
        let targetRotationY = 0;
        let targetRotationX = 0;
        let isAutoRotating = true;

        canvas.addEventListener('mousedown', (e) => {
            isDragging = true;
            isAutoRotating = false;
            prevMousePos = { x: e.clientX, y: e.clientY };
        });

        window.addEventListener('mouseup', () => {
            isDragging = false;
            setTimeout(() => { isAutoRotating = true; }, 3200);
        });

        canvas.addEventListener('mousemove', (e) => {
            if (!isDragging) return;
            const deltaX = e.clientX - prevMousePos.x;
            const deltaY = e.clientY - prevMousePos.y;
            targetRotationY += deltaX * 0.012;
            targetRotationX += deltaY * 0.006;
            targetRotationX = Math.max(-0.25, Math.min(0.25, targetRotationX));
            prevMousePos = { x: e.clientX, y: e.clientY };
        });

        // Touch Interaction
        canvas.addEventListener('touchstart', (e) => {
            if (e.touches.length === 1) {
                isDragging = true;
                isAutoRotating = false;
                prevMousePos = { x: e.touches[0].clientX, y: e.touches[0].clientY };
            }
        }, { passive: true });

        canvas.addEventListener('touchmove', (e) => {
            if (!isDragging || e.touches.length !== 1) return;
            const deltaX = e.touches[0].clientX - prevMousePos.x;
            const deltaY = e.touches[0].clientY - prevMousePos.y;
            targetRotationY += deltaX * 0.014;
            targetRotationX += deltaY * 0.007;
            targetRotationX = Math.max(-0.25, Math.min(0.25, targetRotationX));
            prevMousePos = { x: e.touches[0].clientX, y: e.touches[0].clientY };
        }, { passive: true });

        window.addEventListener('touchend', () => {
            isDragging = false;
            setTimeout(() => { isAutoRotating = true; }, 3200);
        });

        // Toggle Model Suit Color between Maroon and Emerald Green
        const pill = document.querySelector('.hero-3d-pill');
        let currentModel = 'maroon';
        if (pill) {
            pill.style.cursor = 'pointer';
            pill.title = 'Click to switch between Maroon & Emerald Green Suit';
            pill.addEventListener('click', () => {
                currentModel = currentModel === 'maroon' ? 'green' : 'maroon';
                const newImg = currentModel === 'maroon' ? 'assets/images/model_maroon_suit.jpg' : 'assets/images/model_green_suit.jpg';
                textureLoader.load(newImg, (tex) => {
                    canvasMaterial.map = tex;
                    canvasMaterial.needsUpdate = true;
                });
                pill.innerHTML = `<i class="fas fa-sync-alt" style="color:var(--champagne-gold);"></i> Showing ${currentModel === 'maroon' ? 'Maroon' : 'Emerald'} Couture Suit (Click to Switch)`;
            });
        }

        // Responsive Resizing
        const resizeObserver = new ResizeObserver(() => {
            const w = container.clientWidth || 540;
            const h = container.clientHeight || 520;
            camera.aspect = w / h;
            camera.updateProjectionMatrix();
            renderer.setSize(w, h);
        });
        resizeObserver.observe(container);

        // 7. Animation Loop with Breathing Hover
        const clock = new THREE.Clock();

        function animate() {
            requestAnimationFrame(animate);
            const elapsed = clock.getElapsedTime();

            if (isAutoRotating) {
                targetRotationY += 0.0065;
            }

            stageGroup.rotation.y += (targetRotationY - stageGroup.rotation.y) * 0.08;
            stageGroup.rotation.x += (targetRotationX - stageGroup.rotation.x) * 0.08;

            // Organic breathing sway
            stageGroup.position.y = -0.15 + Math.sin(elapsed * 1.6) * 0.035;

            // Specular Light Movement for realistic silk shine
            movingLight.position.x = Math.sin(elapsed * 1.4) * 2;
            movingLight.position.y = Math.cos(elapsed * 1.1) * 1.5;

            // Rotate sparkle dust
            particles.rotation.y = elapsed * 0.03;

            renderer.render(scene, camera);
        }
        animate();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initRealModelShowcase);
    } else {
        initRealModelShowcase();
    }
})();
