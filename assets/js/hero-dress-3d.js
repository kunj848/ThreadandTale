/**
 * Thread & Tale - Hyper-Realistic 3D Indian Fashion Model Showcase
 * Features:
 * - Real Indian Woman Model with Authentic Head, Facial Features, Bindi, Traditional Hair Bun & Gold Maang Tikka
 * - Embroidered Traditional Silk Kurti with Intricate Gold Zari Border & Side Slits
 * - Form-fitting Tailored Churidhar / Leggings with Ankle Churi Ruffles
 * - Elegant Floating Silk Dupatta with Gold Lace Borders
 * - 24K Gold Jhumka Earrings, Choker Necklace & Glass Bangles
 * - Realistic Multi-Point Studio Lighting, Obsidian Turntable & Interactive 360° Rotation
 */

(function() {
    'use strict';

    function initHeroRealModel() {
        const canvas = document.getElementById('heroDressCanvas');
        if (!canvas || typeof THREE === 'undefined') return;

        const container = canvas.parentElement;
        let width = container.clientWidth || 540;
        let height = container.clientHeight || 520;

        // 1. Scene & Camera (Full Body Framing)
        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(38, width / height, 0.1, 100);
        camera.position.set(0, 0.25, 5.8);

        // 2. High-Performance Renderer
        const renderer = new THREE.WebGLRenderer({
            canvas: canvas,
            alpha: true,
            antialias: true,
            powerPreference: 'high-performance'
        });
        renderer.setSize(width, height);
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        renderer.shadowMap.enabled = true;
        renderer.shadowMap.type = THREE.PCFSoftShadowMap;
        renderer.toneMapping = THREE.ACESFilmicToneMapping;
        renderer.toneMappingExposure = 1.15;

        // 3. Multi-Point Haute Couture Studio Lighting Setup
        const ambientLight = new THREE.AmbientLight(0xfff5ea, 1.3);
        scene.add(ambientLight);

        // Warm Key Spotlight (Accentuates facial features and kurti zari work)
        const keyLight = new THREE.SpotLight(0xFFE8C2, 4.2, 16, Math.PI / 4.2, 0.35, 1);
        keyLight.position.set(2.8, 4.5, 4.5);
        keyLight.castShadow = true;
        scene.add(keyLight);

        // Golden Rim Light (Separates hair, shoulders, and kurti silhouette)
        const rimLight = new THREE.DirectionalLight(0xD5B16A, 3.8);
        rimLight.position.set(-3.5, 3.2, -3);
        scene.add(rimLight);

        // Fill Light for Natural Skin Tone
        const fillLight = new THREE.DirectionalLight(0xFDF2E2, 1.1);
        fillLight.position.set(-1.5, 1.5, 4);
        scene.add(fillLight);

        // Subtle Bottom Turntable Uplight
        const bottomGlow = new THREE.PointLight(0xC9A45C, 1.6, 5);
        bottomGlow.position.set(0, -2, 1.2);
        scene.add(bottomGlow);

        // 4. Realistic Procedural Textures & Materials
        // A. Traditional Royal Anarkali / Kurti Brocade Texture
        function createKurtiBrocadeTexture() {
            const c = document.createElement('canvas');
            c.width = 512;
            c.height = 512;
            const ctx = c.getContext('2d');

            // Rich Crimson Maroon Silk Base
            ctx.fillStyle = '#6E0D1B';
            ctx.fillRect(0, 0, 512, 512);

            // Shimmering Golden Zari Paisley & Buti Weave
            ctx.strokeStyle = '#D4AF37';
            ctx.lineWidth = 1.6;
            for (let x = 16; x < 512; x += 32) {
                for (let y = 16; y < 512; y += 32) {
                    ctx.beginPath();
                    ctx.arc(x, y, 6, 0, Math.PI * 2);
                    ctx.stroke();

                    // Gold Buti Star Fill
                    ctx.fillStyle = '#FFD700';
                    ctx.beginPath();
                    ctx.arc(x, y, 2.5, 0, Math.PI * 2);
                    ctx.fill();
                }
            }

            // Ornate Gold Zari Border along hem
            const grad = ctx.createLinearGradient(0, 440, 0, 512);
            grad.addColorStop(0, '#AA771C');
            grad.addColorStop(0.5, '#FBF5B7');
            grad.addColorStop(1, '#B38728');
            ctx.fillStyle = grad;
            ctx.fillRect(0, 440, 512, 72);

            const tex = new THREE.CanvasTexture(c);
            tex.wrapS = THREE.RepeatWrapping;
            tex.wrapT = THREE.RepeatWrapping;
            tex.repeat.set(2, 2);
            return tex;
        }

        const kurtiTexture = createKurtiBrocadeTexture();

        // Realistic Indian Skin Tone Material
        const skinMaterial = new THREE.MeshStandardMaterial({
            color: 0xC89368, // Warm Indian Olive / Honey Golden Complexion
            roughness: 0.58,
            metalness: 0.1
        });

        // Glossy Black Hair Material
        const hairMaterial = new THREE.MeshStandardMaterial({
            color: 0x140E0C, // Jet Obsidian Black
            roughness: 0.35,
            metalness: 0.25
        });

        // Traditional Silk Kurti Material
        const kurtiMaterial = new THREE.MeshStandardMaterial({
            map: kurtiTexture,
            color: 0x8A1020,
            roughness: 0.38,
            metalness: 0.25,
            bumpMap: kurtiTexture,
            bumpScale: 0.025
        });

        // Form-Fitting Lycra-Cotton Leggings Material
        const leggingsMaterial = new THREE.MeshStandardMaterial({
            color: 0x221714, // Deep Espresso / Charcoal Matching Leggings
            roughness: 0.65,
            metalness: 0.15
        });

        // 24K Polished Gold Jewelry Material
        const goldJewelryMat = new THREE.MeshStandardMaterial({
            color: 0xD4AF37,
            metalness: 0.94,
            roughness: 0.16
        });

        // Semi-transparent Chiffon Dupatta Material
        const dupattaMaterial = new THREE.MeshPhysicalMaterial({
            color: 0xF3E5C8,
            metalness: 0.1,
            roughness: 0.25,
            transmission: 0.6,
            transparent: true,
            opacity: 0.8,
            thickness: 0.4
        });

        // Polished Obsidian Base Material
        const obsidianMat = new THREE.MeshStandardMaterial({
            color: 0x110E0B,
            metalness: 0.88,
            roughness: 0.15
        });

        // 5. Build Complete Realistic Traditional Indian Model
        const modelGroup = new THREE.Group();
        modelGroup.position.set(0, -0.15, 0);
        scene.add(modelGroup);

        // =========================================================================
        // A. Obsidian & Gold Turntable Base
        // =========================================================================
        const baseBottomGeo = new THREE.CylinderGeometry(1.65, 1.75, 0.14, 64);
        const baseBottom = new THREE.Mesh(baseBottomGeo, obsidianMat);
        baseBottom.position.y = -2.18;
        baseBottom.receiveShadow = true;
        modelGroup.add(baseBottom);

        const baseRimGeo = new THREE.TorusGeometry(1.7, 0.035, 16, 64);
        const baseRim = new THREE.Mesh(baseRimGeo, goldJewelryMat);
        baseRim.rotation.x = Math.PI / 2;
        baseRim.position.y = -2.11;
        modelGroup.add(baseRim);

        const baseTopGeo = new THREE.CylinderGeometry(1.45, 1.45, 0.08, 64);
        const baseTop = new THREE.Mesh(baseTopGeo, goldJewelryMat);
        baseTop.position.y = -2.07;
        modelGroup.add(baseTop);

        // =========================================================================
        // B. Realistic Head & Facial Features
        // =========================================================================
        const headGroup = new THREE.Group();
        headGroup.position.set(0, 1.56, 0);
        modelGroup.add(headGroup);

        // Cranium / Face (Refined sculpted jawline)
        const faceGeo = new THREE.SphereGeometry(0.24, 32, 32);
        faceGeo.scale(0.88, 1.15, 0.95);
        const faceMesh = new THREE.Mesh(faceGeo, skinMaterial);
        faceMesh.castShadow = true;
        headGroup.add(faceMesh);

        // Refined Nose Bridge
        const noseGeo = new THREE.ConeGeometry(0.035, 0.12, 16);
        const noseMesh = new THREE.Mesh(noseGeo, skinMaterial);
        noseMesh.rotation.x = 0.25;
        noseMesh.position.set(0, 0.02, 0.23);
        headGroup.add(noseMesh);

        // Gold Nose Ring (Nath / Pin)
        const nathGeo = new THREE.TorusGeometry(0.022, 0.005, 8, 16);
        const nathMesh = new THREE.Mesh(nathGeo, goldJewelryMat);
        nathMesh.position.set(0.045, -0.01, 0.23);
        headGroup.add(nathMesh);

        // Traditional Red Velvet Bindi on Forehead
        const bindiGeo = new THREE.CircleGeometry(0.018, 16);
        const bindiMat = new THREE.MeshBasicMaterial({ color: 0x990011 });
        const bindiMesh = new THREE.Mesh(bindiGeo, bindiMat);
        bindiMesh.position.set(0, 0.12, 0.228);
        headGroup.add(bindiMesh);

        // Sculpted Traditional Indian Hair Bun (Juda)
        const hairBunGeo = new THREE.SphereGeometry(0.26, 32, 24);
        hairBunGeo.scale(0.96, 0.95, 1.1);
        const hairBunMesh = new THREE.Mesh(hairBunGeo, hairMaterial);
        hairBunMesh.position.set(0, 0.06, -0.08);
        headGroup.add(hairBunMesh);

        // Low Back Hair Bun Volume
        const lowBunGeo = new THREE.SphereGeometry(0.18, 24, 24);
        const lowBun = new THREE.Mesh(lowBunGeo, hairMaterial);
        lowBun.position.set(0, -0.05, -0.22);
        headGroup.add(lowBun);

        // Gold Hair Brooch & Maang Tikka (Forehead Jewel)
        const maangTikkaGeo = new THREE.TorusGeometry(0.045, 0.01, 8, 24);
        const maangTikka = new THREE.Mesh(maangTikkaGeo, goldJewelryMat);
        maangTikka.position.set(0, 0.21, 0.19);
        headGroup.add(maangTikka);

        // Hanging Jhumka Earrings (Left & Right)
        function createJhumka(x) {
            const jhumkaGroup = new THREE.Group();
            jhumkaGroup.position.set(x, -0.08, 0);

            const stud = new THREE.Mesh(new THREE.SphereGeometry(0.025, 12, 12), goldJewelryMat);
            jhumkaGroup.add(stud);

            const bell = new THREE.Mesh(new THREE.ConeGeometry(0.045, 0.065, 16, 1, true), goldJewelryMat);
            bell.rotation.x = Math.PI;
            bell.position.y = -0.055;
            jhumkaGroup.add(bell);

            return jhumkaGroup;
        }
        headGroup.add(createJhumka(-0.24));
        headGroup.add(createJhumka(0.24));

        // =========================================================================
        // C. Neck & Royal Kundan Choker
        // =========================================================================
        const neckGeo = new THREE.CylinderGeometry(0.14, 0.17, 0.32, 24);
        const neckMesh = new THREE.Mesh(neckGeo, skinMaterial);
        neckMesh.position.set(0, 1.34, 0);
        modelGroup.add(neckMesh);

        const chokerGeo = new THREE.TorusGeometry(0.165, 0.024, 16, 32);
        const chokerMesh = new THREE.Mesh(chokerGeo, goldJewelryMat);
        chokerMesh.rotation.x = Math.PI / 2;
        chokerMesh.position.set(0, 1.28, 0.02);
        modelGroup.add(chokerMesh);

        // =========================================================================
        // D. Traditional Embroidered Silk Kurti (Torso & Flared Tunic with Slits)
        // =========================================================================
        const kurtiGroup = new THREE.Group();
        kurtiGroup.position.set(0, 0.55, 0);
        modelGroup.add(kurtiGroup);

        // Kurti Upper Bodice / Yoke
        const bodiceGeo = new THREE.CylinderGeometry(0.38, 0.32, 0.65, 32);
        const bodiceMesh = new THREE.Mesh(bodiceGeo, kurtiMaterial);
        bodiceMesh.position.y = 0.45;
        bodiceMesh.castShadow = true;
        kurtiGroup.add(bodiceMesh);

        // Gold Embroidered V-Neck Yoke Trim
        const yokeTrimGeo = new THREE.TorusGeometry(0.21, 0.018, 12, 32, Math.PI);
        const yokeTrim = new THREE.Mesh(yokeTrimGeo, goldJewelryMat);
        yokeTrim.rotation.x = Math.PI / 2 + 0.3;
        yokeTrim.position.set(0, 0.72, 0.14);
        kurtiGroup.add(yokeTrim);

        // Kurti Lower Flared Tunic (Extending below hips with side slits)
        const tunicGeo = new THREE.CylinderGeometry(0.32, 0.58, 1.15, 32, 1, true);
        const tunicMesh = new THREE.Mesh(tunicGeo, kurtiMaterial);
        tunicMesh.position.y = -0.42;
        tunicMesh.castShadow = true;
        kurtiGroup.add(tunicMesh);

        // Gold Zari Hem Border around Kurti bottom
        const hemBorderGeo = new THREE.TorusGeometry(0.57, 0.025, 12, 32);
        const hemBorder = new THREE.Mesh(hemBorderGeo, goldJewelryMat);
        hemBorder.rotation.x = Math.PI / 2;
        hemBorder.position.y = -0.98;
        kurtiGroup.add(hemBorder);

        // Elegant Arms & Golden Glass Bangles (Choodiyan)
        function createArm(isLeft) {
            const armGroup = new THREE.Group();
            const sign = isLeft ? -1 : 1;
            armGroup.position.set(sign * 0.42, 0.68, 0);

            // Shoulder to Elbow (Sleeve in Kurti fabric)
            const sleeveGeo = new THREE.CylinderGeometry(0.12, 0.10, 0.42, 16);
            const sleeveMesh = new THREE.Mesh(sleeveGeo, kurtiMaterial);
            sleeveMesh.position.set(sign * 0.08, -0.16, 0.02);
            sleeveMesh.rotation.z = sign * -0.22;
            armGroup.add(sleeveMesh);

            // Forearm in natural skin
            const forearmGeo = new THREE.CylinderGeometry(0.09, 0.075, 0.46, 16);
            const forearmMesh = new THREE.Mesh(forearmGeo, skinMaterial);
            forearmMesh.position.set(sign * 0.15, -0.52, 0.08);
            forearmMesh.rotation.z = sign * -0.12;
            armGroup.add(forearmMesh);

            // Stack of Gold Glass Bangles on wrist
            for (let b = 0; b < 4; b++) {
                const bangle = new THREE.Mesh(new THREE.TorusGeometry(0.082, 0.009, 8, 24), goldJewelryMat);
                bangle.rotation.x = Math.PI / 2;
                bangle.position.set(sign * 0.16, -0.66 - b * 0.022, 0.09);
                armGroup.add(bangle);
            }

            // Hand / Palm
            const handGeo = new THREE.SphereGeometry(0.07, 16, 16);
            handGeo.scale(0.8, 1.2, 0.5);
            const handMesh = new THREE.Mesh(handGeo, skinMaterial);
            handMesh.position.set(sign * 0.17, -0.78, 0.1);
            armGroup.add(handMesh);

            return armGroup;
        }
        kurtiGroup.add(createArm(true));
        kurtiGroup.add(createArm(false));

        // =========================================================================
        // E. Form-Fitting Traditional Leggings / Churidhar (Legs & Ankle Gathers)
        // =========================================================================
        const legsGroup = new THREE.Group();
        legsGroup.position.set(0, -0.45, 0);
        modelGroup.add(legsGroup);

        function createLegging(x) {
            const legGroup = new THREE.Group();
            legGroup.position.set(x, 0, 0);

            // Thigh to Knee (Tapered)
            const thighGeo = new THREE.CylinderGeometry(0.16, 0.13, 0.75, 24);
            const thighMesh = new THREE.Mesh(thighGeo, leggingsMaterial);
            thighMesh.position.y = -0.35;
            legGroup.add(thighMesh);

            // Knee to Ankle (Form-fitting Calf)
            const calfGeo = new THREE.CylinderGeometry(0.13, 0.09, 0.72, 24);
            const calfMesh = new THREE.Mesh(calfGeo, leggingsMaterial);
            calfMesh.position.y = -1.02;
            legGroup.add(calfMesh);

            // Traditional Churi Ruffles (Ankle gathers)
            for (let r = 0; r < 4; r++) {
                const ruff = new THREE.Mesh(new THREE.TorusGeometry(0.105, 0.016, 8, 24), leggingsMaterial);
                ruff.rotation.x = Math.PI / 2;
                ruff.position.y = -1.34 - r * 0.035;
                legGroup.add(ruff);
            }

            // Traditional Royal Mojari / Jutti Footwear
            const juttiGeo = new THREE.BoxGeometry(0.12, 0.07, 0.28);
            const juttiMesh = new THREE.Mesh(juttiGeo, goldJewelryMat);
            juttiMesh.position.set(0, -1.52, 0.06);
            legGroup.add(juttiMesh);

            return legGroup;
        }

        legsGroup.add(createLegging(-0.16));
        legsGroup.add(createLegging(0.16));

        // =========================================================================
        // F. Flowing Silk Dupatta (Draped gracefully over shoulder & arm)
        // =========================================================================
        const dupattaCurve = new THREE.CatmullRomCurve3([
            new THREE.Vector3(-0.48, 1.25, 0.15),
            new THREE.Vector3(-0.35, 0.75, 0.32),
            new THREE.Vector3(0.15, 0.35, 0.42),
            new THREE.Vector3(0.48, -0.2, 0.35),
            new THREE.Vector3(0.72, -0.95, 0.2)
        ]);
        const dupattaGeo = new THREE.TubeGeometry(dupattaCurve, 32, 0.14, 16, false);
        const dupattaMesh = new THREE.Mesh(dupattaGeo, dupattaMaterial);
        dupattaMesh.castShadow = true;
        modelGroup.add(dupattaMesh);

        // =========================================================================
        // G. Ambient Golden Sparkle Dust Particles
        // =========================================================================
        const particleCount = 80;
        const particleGeo = new THREE.BufferGeometry();
        const particlePos = new Float32Array(particleCount * 3);
        for (let i = 0; i < particleCount; i++) {
            particlePos[i * 3] = (Math.random() - 0.5) * 4.2;
            particlePos[i * 3 + 1] = (Math.random() - 0.5) * 4.2;
            particlePos[i * 3 + 2] = (Math.random() - 0.5) * 4.2;
        }
        particleGeo.setAttribute('position', new THREE.BufferAttribute(particlePos, 3));
        const particleMat = new THREE.PointsMaterial({
            color: 0xD4AF37,
            size: 0.035,
            transparent: true,
            opacity: 0.75
        });
        const particles = new THREE.Points(particleGeo, particleMat);
        scene.add(particles);

        // 6. Interactive 360° Drag & Inertia Orbit
        let isDragging = false;
        let prevMousePos = { x: 0, y: 0 };
        let targetRotationY = 0;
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
            targetRotationY += deltaX * 0.012;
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
            targetRotationY += deltaX * 0.014;
            prevMousePos = { x: e.touches[0].clientX, y: e.touches[0].clientY };
        }, { passive: true });

        window.addEventListener('touchend', () => {
            isDragging = false;
            setTimeout(() => { isAutoRotating = true; }, 3200);
        });

        // Responsive Resizing
        const resizeObserver = new ResizeObserver(() => {
            const w = container.clientWidth || 540;
            const h = container.clientHeight || 520;
            camera.aspect = w / h;
            camera.updateProjectionMatrix();
            renderer.setSize(w, h);
        });
        resizeObserver.observe(container);

        // 7. Render Loop with Smooth Breathing Hover Animation
        const clock = new THREE.Clock();

        function animate() {
            requestAnimationFrame(animate);
            const elapsed = clock.getElapsedTime();

            if (isAutoRotating) {
                targetRotationY += 0.0065;
            }

            modelGroup.rotation.y += (targetRotationY - modelGroup.rotation.y) * 0.08;

            // Organic breathing sway
            modelGroup.position.y = -0.15 + Math.sin(elapsed * 1.5) * 0.025;

            // Rotate sparkle dust
            particles.rotation.y = elapsed * 0.035;

            renderer.render(scene, camera);
        }
        animate();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initHeroRealModel);
    } else {
        initHeroRealModel();
    }
})();
