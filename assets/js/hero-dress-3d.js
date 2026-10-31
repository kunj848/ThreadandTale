/**
 * Thread & Tale - Realistic 3D Traditional Royal Indian Mannequin & Bridal Dress Showcase
 * Built with Three.js Procedural Geometry, Physically Based Rendering (PBR), and Liquid Glass Lighting.
 */

(function() {
    'use strict';

    function initHeroMannequin() {
        const canvas = document.getElementById('heroDressCanvas');
        if (!canvas || typeof THREE === 'undefined') return;

        const container = canvas.parentElement;
        let width = container.clientWidth || 540;
        let height = container.clientHeight || 520;

        // 1. Scene & Camera
        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(40, width / height, 0.1, 100);
        camera.position.set(0, 0.6, 5.2);

        // 2. Renderer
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
        renderer.toneMappingExposure = 1.1;

        // 3. Dynamic Studio & Liquid Glass Lighting Setup
        const ambientLight = new THREE.AmbientLight(0xfff7ea, 1.4);
        scene.add(ambientLight);

        // Warm Key Light (Spotlight highlighting the zari brocade)
        const keyLight = new THREE.SpotLight(0xFFE8C2, 3.8, 15, Math.PI / 4, 0.4, 1);
        keyLight.position.set(3, 5, 4);
        keyLight.castShadow = true;
        scene.add(keyLight);

        // Champagne Gold Rim Light (Creates royal couture silhouette separation)
        const rimLight = new THREE.DirectionalLight(0xD5B16A, 3.5);
        rimLight.position.set(-4, 3, -3);
        scene.add(rimLight);

        // Bottom Uplight from Obsidian Base
        const uplight = new THREE.PointLight(0xC9A45C, 1.8, 6);
        uplight.position.set(0, -1.8, 1);
        scene.add(uplight);

        // Soft Fill Light
        const fillLight = new THREE.DirectionalLight(0xffffff, 0.8);
        fillLight.position.set(0, 2, 5);
        scene.add(fillLight);

        // 4. Luxury PBR Materials
        // A. Royal Banarasi / Champagne Gold Zari Fabric Texture Generator
        function createZariFabricTexture() {
            const c = document.createElement('canvas');
            c.width = 512;
            c.height = 512;
            const ctx = c.getContext('2d');

            // Rich Crimson / Royal Maroon base
            ctx.fillStyle = '#680E1C';
            ctx.fillRect(0, 0, 512, 512);

            // Intricate Golden Zari Paisley & Floral Motif Grid
            ctx.strokeStyle = '#D4AF37';
            ctx.lineWidth = 1.8;
            for (let x = 16; x < 512; x += 32) {
                for (let y = 16; y < 512; y += 32) {
                    ctx.beginPath();
                    ctx.arc(x, y, 7, 0, Math.PI * 2);
                    ctx.stroke();

                    // Inner Zari Diamond
                    ctx.fillStyle = '#FFD700';
                    ctx.beginPath();
                    ctx.moveTo(x, y - 5);
                    ctx.lineTo(x + 5, y);
                    ctx.lineTo(x, y + 5);
                    ctx.lineTo(x - 5, y);
                    ctx.closePath();
                    ctx.fill();
                }
            }

            // Brocade Gold Border Stripe
            const grad = ctx.createLinearGradient(0, 420, 0, 512);
            grad.addColorStop(0, '#B38728');
            grad.addColorStop(0.5, '#FBF5B7');
            grad.addColorStop(1, '#AA771C');
            ctx.fillStyle = grad;
            ctx.fillRect(0, 440, 512, 72);

            const tex = new THREE.CanvasTexture(c);
            tex.wrapS = THREE.RepeatWrapping;
            tex.wrapT = THREE.RepeatWrapping;
            tex.repeat.set(3, 3);
            return tex;
        }

        const zariTexture = createZariFabricTexture();

        // Royal Silk Lehenga Fabric Material
        const dressFabricMaterial = new THREE.MeshStandardMaterial({
            map: zariTexture,
            color: 0x8C1224, // Deep Royal Crimson / Maroon Silk
            roughness: 0.38,
            metalness: 0.28,
            bumpMap: zariTexture,
            bumpScale: 0.03
        });

        // 24K Polished Gold Material
        const goldMaterial = new THREE.MeshStandardMaterial({
            color: 0xD4AF37,
            metalness: 0.92,
            roughness: 0.18
        });

        // Semi-transparent Chiffon Dupatta Veil Material
        const dupattaMaterial = new THREE.MeshPhysicalMaterial({
            color: 0xEAD8B1,
            metalness: 0.1,
            roughness: 0.25,
            transmission: 0.65,
            transparent: true,
            opacity: 0.75,
            thickness: 0.5
        });

        // Polished Black Obsidian Material
        const obsidianMaterial = new THREE.MeshStandardMaterial({
            color: 0x110E0B,
            metalness: 0.88,
            roughness: 0.15
        });

        // 5. The Royal Traditional Woman Wear Mannequin Group
        const modelGroup = new THREE.Group();
        modelGroup.position.set(0, -0.2, 0);
        scene.add(modelGroup);

        // A. Multi-stepped Luxury Turntable Base
        const baseBottomGeo = new THREE.CylinderGeometry(1.6, 1.7, 0.15, 64);
        const baseBottom = new THREE.Mesh(baseBottomGeo, obsidianMaterial);
        baseBottom.position.y = -1.95;
        baseBottom.receiveShadow = true;
        modelGroup.add(baseBottom);

        const baseRimGeo = new THREE.TorusGeometry(1.65, 0.035, 16, 64);
        const baseRim = new THREE.Mesh(baseRimGeo, goldMaterial);
        baseRim.rotation.x = Math.PI / 2;
        baseRim.position.y = -1.88;
        modelGroup.add(baseRim);

        const baseTopGeo = new THREE.CylinderGeometry(1.4, 1.4, 0.08, 64);
        const baseTop = new THREE.Mesh(baseTopGeo, goldMaterial);
        baseTop.position.y = -1.84;
        modelGroup.add(baseTop);

        // Stand Pedestal Column
        const standColGeo = new THREE.CylinderGeometry(0.045, 0.055, 0.5, 24);
        const standCol = new THREE.Mesh(standColGeo, goldMaterial);
        standCol.position.y = -1.6;
        modelGroup.add(standCol);

        // B. Flared Fluted Royal Lehenga Skirt
        // Crafted with graceful conical flare & organic draping folds
        const skirtGeo = new THREE.CylinderGeometry(0.42, 1.25, 1.75, 64, 32, true);
        const skirtPos = skirtGeo.attributes.position;
        for (let i = 0; i < skirtPos.count; i++) {
            const y = skirtPos.getY(i);
            const x = skirtPos.getX(i);
            const z = skirtPos.getZ(i);
            const angle = Math.atan2(z, x);
            const radius = Math.sqrt(x * x + z * z);
            
            // Generate 12 elegant rhythmic pleat flutes
            const pleatWave = Math.sin(angle * 12) * 0.065 * ((1.75 - y) / 1.75);
            skirtPos.setX(i, (radius + pleatWave) * Math.cos(angle));
            skirtPos.setZ(i, (radius + pleatWave) * Math.sin(angle));
        }
        skirtGeo.computeVertexNormals();

        const skirtMesh = new THREE.Mesh(skirtGeo, dressFabricMaterial);
        skirtMesh.position.y = -0.75;
        skirtMesh.castShadow = true;
        skirtMesh.receiveShadow = true;
        modelGroup.add(skirtMesh);

        // Ornate Embroidered Skirt Hem Border
        const borderTorusGeo = new THREE.TorusGeometry(1.24, 0.035, 16, 64);
        const borderTorus = new THREE.Mesh(borderTorusGeo, goldMaterial);
        borderTorus.rotation.x = Math.PI / 2;
        borderTorus.position.y = -1.62;
        modelGroup.add(borderTorus);

        // C. Gold Kamarbandh (Waist Jewel / Belt)
        const kamarbandhGeo = new THREE.TorusGeometry(0.43, 0.025, 16, 48);
        const kamarbandh = new THREE.Mesh(kamarbandhGeo, goldMaterial);
        kamarbandh.rotation.x = Math.PI / 2;
        kamarbandh.position.y = 0.12;
        modelGroup.add(kamarbandh);

        // D. Tailored Choli / Kurti Blouse (Torso)
        const torsoGeo = new THREE.CylinderGeometry(0.48, 0.38, 0.72, 48);
        const torsoMesh = new THREE.Mesh(torsoGeo, dressFabricMaterial);
        torsoMesh.position.y = 0.48;
        torsoMesh.castShadow = true;
        modelGroup.add(torsoMesh);

        // Blouse Golden Neckline & Zari Yoke
        const necklineGeo = new THREE.TorusGeometry(0.25, 0.025, 16, 32);
        const neckline = new THREE.Mesh(necklineGeo, goldMaterial);
        neckline.rotation.x = Math.PI / 2;
        neckline.position.set(0, 0.84, 0.12);
        modelGroup.add(neckline);

        // Royal Kundan Choker Necklace
        const necklaceGeo = new THREE.TorusGeometry(0.24, 0.03, 16, 32);
        const necklace = new THREE.Mesh(necklaceGeo, goldMaterial);
        necklace.rotation.x = Math.PI / 2 + 0.15;
        necklace.position.set(0, 0.88, 0.08);
        modelGroup.add(necklace);

        // Mannequin Neck & Upper Décolletage
        const neckGeo = new THREE.CylinderGeometry(0.18, 0.22, 0.38, 32);
        const mannequinSkinMat = new THREE.MeshStandardMaterial({
            color: 0x2A2018, // Matte dark obsidian / mannequin finish
            roughness: 0.35,
            metalness: 0.7
        });
        const neck = new THREE.Mesh(neckGeo, mannequinSkinMat);
        neck.position.y = 0.98;
        modelGroup.add(neck);

        // Crown / Architectural Finial Cap on top
        const finialCapGeo = new THREE.SphereGeometry(0.12, 24, 24);
        const finialCap = new THREE.Mesh(finialCapGeo, goldMaterial);
        finialCap.position.y = 1.25;
        modelGroup.add(finialCap);

        // E. Flowing Dupatta Drape (Diagonal Shoulder Cascade)
        const dupattaCurve = new THREE.CatmullRomCurve3([
            new THREE.Vector3(-0.55, 0.85, 0.1),
            new THREE.Vector3(-0.45, 0.5, 0.35),
            new THREE.Vector3(0.1, 0.15, 0.48),
            new THREE.Vector3(0.55, -0.4, 0.4),
            new THREE.Vector3(0.85, -1.1, 0.25)
        ]);
        const dupattaGeo = new THREE.TubeGeometry(dupattaCurve, 32, 0.16, 16, false);
        const dupattaMesh = new THREE.Mesh(dupattaGeo, dupattaMaterial);
        dupattaMesh.castShadow = true;
        modelGroup.add(dupattaMesh);

        // F. Ambient Floating Golden Sparkle Particles
        const particleCount = 70;
        const particleGeo = new THREE.BufferGeometry();
        const particlePos = new Float32Array(particleCount * 3);
        for (let i = 0; i < particleCount; i++) {
            particlePos[i * 3] = (Math.random() - 0.5) * 3.5;
            particlePos[i * 3 + 1] = (Math.random() - 0.5) * 3.5;
            particlePos[i * 3 + 2] = (Math.random() - 0.5) * 3.5;
        }
        particleGeo.setAttribute('position', new THREE.BufferAttribute(particlePos, 3));
        const particleMat = new THREE.PointsMaterial({
            color: 0xD4AF37,
            size: 0.035,
            transparent: true,
            opacity: 0.8
        });
        const particles = new THREE.Points(particleGeo, particleMat);
        scene.add(particles);

        // 6. Interactive Drag & 360° Orbit Rotation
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
            setTimeout(() => { isAutoRotating = true; }, 3000);
        });

        canvas.addEventListener('mousemove', (e) => {
            if (!isDragging) return;
            const deltaX = e.clientX - prevMousePos.x;
            targetRotationY += deltaX * 0.012;
            prevMousePos = { x: e.clientX, y: e.clientY };
        });

        // Touch support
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
            setTimeout(() => { isAutoRotating = true; }, 3000);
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

        // 7. Render Animation Loop
        const clock = new THREE.Clock();

        function animate() {
            requestAnimationFrame(animate);
            const elapsed = clock.getElapsedTime();

            if (isAutoRotating) {
                targetRotationY += 0.007;
            }

            modelGroup.rotation.y += (targetRotationY - modelGroup.rotation.y) * 0.08;

            // Subtle gentle breathing hover movement
            modelGroup.position.y = -0.2 + Math.sin(elapsed * 1.5) * 0.035;

            // Rotating sparkle particle field
            particles.rotation.y = elapsed * 0.04;

            renderer.render(scene, camera);
        }
        animate();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initHeroMannequin);
    } else {
        initHeroMannequin();
    }
})();
