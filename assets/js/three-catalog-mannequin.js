/**
 * Thread & Tale - Three.js Haute Couture Realistic 3D Product Showcase
 * Features:
 * - Dynamic 3D Product Canvas mapping actual catalog product images in high fidelity
 * - Curved luxury tapestry drape profile with 24k gold gilded framing
 * - Stepped black obsidian & polished gold turntable turntable base with contact shadow
 * - Architectural golden halo arch & luxury boutique shopping bag & gift box
 * - Multi-light studio setup (Key, Golden Rim, Fill & Orbiting Specular highlight)
 * - Orbit, 360° mouse/touch rotation with inertia, hover parallax & wheel zoom
 * - Smooth transition when selecting any product from table or grid
 * - Interactive UI controls (Prev/Next, Auto-Spin toggle, Reset Angle)
 */

(function () {
    'use strict';

    let scene, camera, renderer;
    let showcaseGroup, canvasMesh, canvasMaterial;
    let textureLoader, textureCache = new Map();
    let currentProductIndex = 0;
    let productsList = [];

    let isDragging = false;
    let previousMousePosition = { x: 0, y: 0 };
    let rotationVelocity = { x: 0, y: 0 };
    let targetRotationY = 0;
    let targetRotationX = 0;
    let isAutoRotating = true;
    let mouseParallax = { x: 0, y: 0 };
    let baseCameraDistance = 6.8;

    // Contact shadow texture generator for realistic floor grounding
    function createContactShadowTexture() {
        const shadowCanvas = document.createElement('canvas');
        shadowCanvas.width = 256;
        shadowCanvas.height = 256;
        const ctx = shadowCanvas.getContext('2d');

        const gradient = ctx.createRadialGradient(128, 128, 0, 128, 128, 120);
        gradient.addColorStop(0, 'rgba(0, 0, 0, 0.65)');
        gradient.addColorStop(0.35, 'rgba(15, 10, 5, 0.4)');
        gradient.addColorStop(0.7, 'rgba(20, 15, 10, 0.12)');
        gradient.addColorStop(1, 'rgba(0, 0, 0, 0)');

        ctx.fillStyle = gradient;
        ctx.fillRect(0, 0, 256, 256);

        const tex = new THREE.CanvasTexture(shadowCanvas);
        tex.needsUpdate = true;
        return tex;
    }

    // Default placeholder texture if image fails
    function createDefaultTexture(text) {
        const c = document.createElement('canvas');
        c.width = 512;
        c.height = 640;
        const ctx = c.getContext('2d');

        // Luxury background gradient
        const bgGrad = ctx.createLinearGradient(0, 0, 512, 640);
        bgGrad.addColorStop(0, '#1E140C');
        bgGrad.addColorStop(0.5, '#2A1C12');
        bgGrad.addColorStop(1, '#150E08');
        ctx.fillStyle = bgGrad;
        ctx.fillRect(0, 0, 512, 640);

        // Gold inner border
        ctx.strokeStyle = '#D4AF37';
        ctx.lineWidth = 6;
        ctx.strokeRect(20, 20, 472, 600);

        // Monogram
        ctx.fillStyle = '#D4AF37';
        ctx.font = 'bold 36px "Playfair Display", serif';
        ctx.textAlign = 'center';
        ctx.fillText('THREAD & TALE', 256, 280);

        ctx.font = 'italic 20px "Alex Brush", cursive';
        ctx.fillStyle = '#E8D5B5';
        ctx.fillText('Haute Couture Luxury', 256, 320);

        if (text) {
            ctx.font = '600 16px "Plus Jakarta Sans", sans-serif';
            ctx.fillStyle = '#C5A059';
            ctx.fillText(text.substring(0, 32), 256, 380);
        }

        const tex = new THREE.CanvasTexture(c);
        tex.needsUpdate = true;
        return tex;
    }

    function initCatalog3DModel() {
        const canvas = document.getElementById('mannequinCanvas');
        if (!canvas || typeof THREE === 'undefined') return;

        const container = canvas.parentElement;
        let width = container.clientWidth || 500;
        let height = container.clientHeight || 260;

        // Extract products from window.CATALOG_PRODUCTS or fallback
        if (window.CATALOG_PRODUCTS && Array.isArray(window.CATALOG_PRODUCTS) && window.CATALOG_PRODUCTS.length > 0) {
            productsList = window.CATALOG_PRODUCTS;
        } else {
            // Fallback product list
            productsList = [
                {
                    id: 1,
                    name: 'Haute Couture Silk Collection',
                    sku: 'TT-001',
                    price_formatted: '₹4,999',
                    category_name: 'Women Collection',
                    image_url: 'assets/images/kurti.jpg'
                }
            ];
        }

        // 1. Scene & Camera Setup
        scene = new THREE.Scene();

        camera = new THREE.PerspectiveCamera(32, width / height, 0.1, 100);
        camera.position.set(0, 0.35, baseCameraDistance);

        renderer = new THREE.WebGLRenderer({
            canvas: canvas,
            alpha: true,
            antialias: true,
            powerPreference: 'high-performance'
        });
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        renderer.setSize(width, height);
        renderer.toneMapping = THREE.ACESFilmicToneMapping;
        renderer.toneMappingExposure = 1.35;
        if (THREE.sRGBEncoding) {
            renderer.outputEncoding = THREE.sRGBEncoding;
        }

        textureLoader = new THREE.TextureLoader();

        // 2. High-End Studio Lighting for Realistic Materials
        const ambientLight = new THREE.AmbientLight(0xFFF6E8, 1.4);
        scene.add(ambientLight);

        // Key Light (Warm Sunlight / Key Studio Light)
        const keyLight = new THREE.DirectionalLight(0xFFF2D6, 2.5);
        keyLight.position.set(3.8, 5.2, 4.5);
        scene.add(keyLight);

        // Golden Rim Light (creates exquisite gold couture rim highlights)
        const rimLight = new THREE.DirectionalLight(0xD4AF37, 3.2);
        rimLight.position.set(-3.5, 4.0, -3.2);
        scene.add(rimLight);

        // Soft Front Fill PointLight
        const fillLight = new THREE.PointLight(0xFCE8C3, 1.2, 14);
        fillLight.position.set(-0.5, 1.2, 4.2);
        scene.add(fillLight);

        // Dynamic Moving Specular Highlight
        const specularHighlight = new THREE.PointLight(0xFFFFFF, 0.9, 8);
        specularHighlight.position.set(0.5, 2.0, 3.0);
        scene.add(specularHighlight);

        // 3. Gold & Premium Materials
        const goldMirrorMat = new THREE.MeshStandardMaterial({
            color: 0xD4AF37,
            roughness: 0.18,
            metalness: 0.92,
            envMapIntensity: 1.8
        });

        const darkObsidianMat = new THREE.MeshStandardMaterial({
            color: 0x14100D,
            roughness: 0.22,
            metalness: 0.85
        });

        const darkBronzeMat = new THREE.MeshStandardMaterial({
            color: 0x2A1F16,
            roughness: 0.38,
            metalness: 0.7
        });

        const velvetBackMat = new THREE.MeshStandardMaterial({
            color: 0x1A1410,
            roughness: 0.65,
            metalness: 0.35,
            side: THREE.BackSide
        });

        const blackBagMat = new THREE.MeshStandardMaterial({
            color: 0x18130F,
            roughness: 0.42,
            metalness: 0.3
        });

        const giftBoxMat = new THREE.MeshStandardMaterial({
            color: 0xFAF2E6,
            roughness: 0.28,
            metalness: 0.45
        });

        // 4. Main Turntable Showcase Group
        showcaseGroup = new THREE.Group();
        showcaseGroup.position.set(0, -0.65, 0);
        scene.add(showcaseGroup);

        // ==========================================
        // A. Contact Floor Ground Shadow
        // ==========================================
        const shadowPlaneGeo = new THREE.PlaneGeometry(3.6, 3.6);
        const shadowPlaneMat = new THREE.MeshBasicMaterial({
            map: createContactShadowTexture(),
            transparent: true,
            opacity: 0.85,
            depthWrite: false
        });
        const shadowPlane = new THREE.Mesh(shadowPlaneGeo, shadowPlaneMat);
        shadowPlane.rotation.x = -Math.PI / 2;
        shadowPlane.position.y = -1.18;
        showcaseGroup.add(shadowPlane);

        // ==========================================
        // B. Stepped Luxury Obsidian & Gold Turntable
        // ==========================================
        // Bottom Base Step (Obsidian)
        const baseGeo = new THREE.CylinderGeometry(1.52, 1.62, 0.14, 64);
        const baseMesh = new THREE.Mesh(baseGeo, darkObsidianMat);
        baseMesh.position.y = -1.11;
        showcaseGroup.add(baseMesh);

        // Outer Polished Gold Rim
        const goldRimGeo = new THREE.TorusGeometry(1.54, 0.032, 16, 64);
        const goldRimMesh = new THREE.Mesh(goldRimGeo, goldMirrorMat);
        goldRimMesh.rotation.x = Math.PI / 2;
        goldRimMesh.position.y = -1.04;
        showcaseGroup.add(goldRimMesh);

        // Rotating Turntable Platter (Bronze / Gold trimmed)
        const platterGeo = new THREE.CylinderGeometry(1.36, 1.36, 0.08, 64);
        const platterMesh = new THREE.Mesh(platterGeo, darkBronzeMat);
        platterMesh.position.y = -0.98;
        showcaseGroup.add(platterMesh);

        const platterTrimGeo = new THREE.TorusGeometry(1.36, 0.022, 16, 64);
        const platterTrimMesh = new THREE.Mesh(platterTrimGeo, goldMirrorMat);
        platterTrimMesh.rotation.x = Math.PI / 2;
        platterTrimMesh.position.y = -0.94;
        showcaseGroup.add(platterTrimMesh);

        // Center Mount Column
        const centerColGeo = new THREE.CylinderGeometry(0.06, 0.07, 0.45, 24);
        const centerCol = new THREE.Mesh(centerColGeo, goldMirrorMat);
        centerCol.position.y = -0.74;
        showcaseGroup.add(centerCol);

        // ==========================================
        // C. Architectural Gold Display Easel Stand
        // ==========================================
        const easelGroup = new THREE.Group();
        easelGroup.position.y = 0.42;
        showcaseGroup.add(easelGroup);

        // Vertical Gold Support Pillars Left & Right
        const pillarGeo = new THREE.CylinderGeometry(0.032, 0.032, 2.35, 24);
        const pillarL = new THREE.Mesh(pillarGeo, goldMirrorMat);
        pillarL.position.set(-0.95, -0.05, -0.05);
        easelGroup.add(pillarL);

        const pillarR = new THREE.Mesh(pillarGeo, goldMirrorMat);
        pillarR.position.set(0.95, -0.05, -0.05);
        easelGroup.add(pillarR);

        // Spherical Finials on top of pillars
        const finialGeo = new THREE.SphereGeometry(0.075, 24, 24);
        const finialL = new THREE.Mesh(finialGeo, goldMirrorMat);
        finialL.position.set(-0.95, 1.15, -0.05);
        easelGroup.add(finialL);

        const finialR = new THREE.Mesh(finialGeo, goldMirrorMat);
        finialR.position.set(0.95, 1.15, -0.05);
        easelGroup.add(finialR);

        // Bottom Display Shelf Rail
        const shelfGeo = new THREE.BoxGeometry(1.98, 0.05, 0.12);
        const shelfMesh = new THREE.Mesh(shelfGeo, goldMirrorMat);
        shelfMesh.position.set(0, -1.02, 0.02);
        easelGroup.add(shelfMesh);

        // Top Arch Crown Rail
        const topArchGeo = new THREE.TorusGeometry(0.95, 0.028, 16, 48, Math.PI);
        const topArch = new THREE.Mesh(topArchGeo, goldMirrorMat);
        topArch.position.set(0, 1.15, -0.05);
        easelGroup.add(topArch);

        // Top Arch Crown Jewel
        const crownJewelGeo = new THREE.SphereGeometry(0.09, 24, 24);
        const crownJewel = new THREE.Mesh(crownJewelGeo, goldMirrorMat);
        crownJewel.position.set(0, 2.12, -0.05);
        easelGroup.add(crownJewel);

        // ==========================================
        // D. 3D Realistic Curved Product Canvas (Texture Mapped)
        // ==========================================
        const canvasWidth = 1.72;
        const canvasHeight = 2.05;

        // Curved plane geometry for realistic couture fabric drape & depth
        const canvasGeo = new THREE.PlaneGeometry(canvasWidth, canvasHeight, 48, 24);
        const posAttr = canvasGeo.attributes.position;
        for (let i = 0; i < posAttr.count; i++) {
            const x = posAttr.getX(i);
            // Gentle parabolic curvature: edges curve slightly back, center bulges forward
            const normalizedX = x / (canvasWidth * 0.5);
            const z = (1 - normalizedX * normalizedX) * 0.11;
            posAttr.setZ(i, z);
        }
        canvasGeo.computeVertexNormals();

        // Canvas Material
        canvasMaterial = new THREE.MeshStandardMaterial({
            map: null,
            roughness: 0.35,
            metalness: 0.1,
            side: THREE.FrontSide
        });

        canvasMesh = new THREE.Mesh(canvasGeo, canvasMaterial);
        canvasMesh.position.set(0, 0.05, 0.02);
        easelGroup.add(canvasMesh);

        // Backside Velvet Cover
        const backCoverMesh = new THREE.Mesh(canvasGeo.clone(), velvetBackMat);
        backCoverMesh.position.set(0, 0.05, 0.015);
        easelGroup.add(backCoverMesh);

        // Delicate Gold Bezel Frame around Canvas
        const frameTopGeo = new THREE.BoxGeometry(canvasWidth + 0.08, 0.035, 0.04);
        const frameTop = new THREE.Mesh(frameTopGeo, goldMirrorMat);
        frameTop.position.set(0, 1.08, 0.04);
        easelGroup.add(frameTop);

        const frameBottom = frameTop.clone();
        frameBottom.position.set(0, -0.98, 0.04);
        easelGroup.add(frameBottom);

        const frameSideGeo = new THREE.BoxGeometry(0.035, canvasHeight + 0.08, 0.04);
        const frameL = new THREE.Mesh(frameSideGeo, goldMirrorMat);
        frameL.position.set(-canvasWidth * 0.5 - 0.02, 0.05, 0.04);
        easelGroup.add(frameL);

        const frameR = new THREE.Mesh(frameSideGeo, goldMirrorMat);
        frameR.position.set(canvasWidth * 0.5 + 0.02, 0.05, 0.04);
        easelGroup.add(frameR);

        // 4 Golden Corner Bosses
        const cornerBossGeo = new THREE.SphereGeometry(0.045, 16, 16);
        const corners = [
            [-canvasWidth * 0.5 - 0.02, 1.08],
            [canvasWidth * 0.5 + 0.02, 1.08],
            [-canvasWidth * 0.5 - 0.02, -0.98],
            [canvasWidth * 0.5 + 0.02, -0.98]
        ];
        corners.forEach(([cx, cy]) => {
            const boss = new THREE.Mesh(cornerBossGeo, goldMirrorMat);
            boss.position.set(cx, cy, 0.06);
            easelGroup.add(boss);
        });

        // ==========================================
        // E. 3D Luxury Shopping Bag & Gift Box
        // ==========================================
        // 1. Thread & Tale Matte Black & Gold Boutique Bag
        const bagGroup = new THREE.Group();
        bagGroup.position.set(-1.08, -0.66, 0.38);
        bagGroup.rotation.y = 0.35;
        showcaseGroup.add(bagGroup);

        const bagBody = new THREE.Mesh(new THREE.BoxGeometry(0.58, 0.72, 0.3), blackBagMat);
        bagGroup.add(bagBody);

        const bagBadge = new THREE.Mesh(new THREE.BoxGeometry(0.24, 0.16, 0.015), goldMirrorMat);
        bagBadge.position.set(0, 0.06, 0.155);
        bagGroup.add(bagBadge);

        // Rope Handles
        const handleCurve = new THREE.CatmullRomCurve3([
            new THREE.Vector3(-0.14, 0.36, 0),
            new THREE.Vector3(-0.08, 0.58, 0.06),
            new THREE.Vector3(0.08, 0.58, 0.06),
            new THREE.Vector3(0.14, 0.36, 0)
        ]);
        const handleGeo = new THREE.TubeGeometry(handleCurve, 20, 0.015, 8, false);
        const handle1 = new THREE.Mesh(handleGeo, goldMirrorMat);
        bagGroup.add(handle1);

        const handle2 = handle1.clone();
        handle2.position.z = -0.04;
        bagGroup.add(handle2);

        // 2. Champagne Silk Gift Box with Metallic Gold Bow
        const giftGroup = new THREE.Group();
        giftGroup.position.set(1.08, -0.76, 0.42);
        giftGroup.rotation.y = -0.32;
        showcaseGroup.add(giftGroup);

        const boxMesh = new THREE.Mesh(new THREE.BoxGeometry(0.52, 0.44, 0.52), giftBoxMat);
        giftGroup.add(boxMesh);

        const ribH = new THREE.Mesh(new THREE.BoxGeometry(0.54, 0.45, 0.08), goldMirrorMat);
        giftGroup.add(ribH);
        const ribV = new THREE.Mesh(new THREE.BoxGeometry(0.08, 0.45, 0.54), goldMirrorMat);
        giftGroup.add(ribV);

        // Bow Loops
        const bowGeo = new THREE.TorusGeometry(0.085, 0.02, 12, 24);
        const bow1 = new THREE.Mesh(bowGeo, goldMirrorMat);
        bow1.position.set(-0.05, 0.26, 0);
        bow1.rotation.z = Math.PI / 4;
        bow1.scale.set(1, 0.6, 1);
        giftGroup.add(bow1);

        const bow2 = new THREE.Mesh(bowGeo, goldMirrorMat);
        bow2.position.set(0.05, 0.26, 0);
        bow2.rotation.z = -Math.PI / 4;
        bow2.scale.set(1, 0.6, 1);
        giftGroup.add(bow2);

        // ==========================================
        // F. Architectural Gold Halo Arch
        // ==========================================
        const archGeo = new THREE.TorusGeometry(2.1, 0.038, 16, 64, Math.PI);
        const archMesh = new THREE.Mesh(archGeo, goldMirrorMat);
        archMesh.position.set(0, 0.65, -0.65);
        showcaseGroup.add(archMesh);

        // ==========================================
        // G. Floating Golden Sparkle Dust Particles
        // ==========================================
        const particleCount = 120;
        const particleGeo = new THREE.BufferGeometry();
        const pPositions = new Float32Array(particleCount * 3);
        const pSpeeds = new Float32Array(particleCount);

        for (let i = 0; i < particleCount; i++) {
            pPositions[i * 3] = (Math.random() - 0.5) * 5.2;
            pPositions[i * 3 + 1] = Math.random() * 3.4 - 1.1;
            pPositions[i * 3 + 2] = (Math.random() - 0.5) * 3.0;
            pSpeeds[i] = 0.003 + Math.random() * 0.004;
        }
        particleGeo.setAttribute('position', new THREE.BufferAttribute(pPositions, 3));

        const particleMat = new THREE.PointsMaterial({
            color: 0xF7D88C,
            size: 0.065,
            transparent: true,
            opacity: 0.75,
            blending: THREE.AdditiveBlending
        });
        const particles = new THREE.Points(particleGeo, particleMat);
        scene.add(particles);

        // 5. Load Initial Active Product
        loadProductTexture(0);

        // 6. User Orbit, Touch & Drag Controls
        function onPointerDown(e) {
            isDragging = true;
            const clientX = e.clientX || (e.touches && e.touches[0].clientX);
            const clientY = e.clientY || (e.touches && e.touches[0].clientY);
            previousMousePosition = { x: clientX, y: clientY };
        }

        function onPointerMove(e) {
            const clientX = e.clientX || (e.touches && e.touches[0].clientX);
            const clientY = e.clientY || (e.touches && e.touches[0].clientY);

            if (isDragging) {
                const deltaX = clientX - previousMousePosition.x;
                const deltaY = clientY - previousMousePosition.y;

                rotationVelocity.y = deltaX * 0.008;
                rotationVelocity.x = deltaY * 0.004;

                targetRotationY += rotationVelocity.y;
                targetRotationX = Math.max(-0.28, Math.min(0.35, targetRotationX + rotationVelocity.x));

                previousMousePosition = { x: clientX, y: clientY };
            } else {
                // Subtle hover parallax
                const rect = canvas.getBoundingClientRect();
                const relX = (clientX - rect.left) / rect.width - 0.5;
                const relY = (clientY - rect.top) / rect.height - 0.5;
                mouseParallax.x = relX * 0.22;
                mouseParallax.y = relY * 0.12;
            }
        }

        function onPointerUp() {
            isDragging = false;
        }

        function onWheel(e) {
            e.preventDefault();
            const zoomDelta = e.deltaY * 0.004;
            baseCameraDistance = Math.max(4.8, Math.min(8.8, baseCameraDistance + zoomDelta));
            camera.position.z = baseCameraDistance;
        }

        canvas.addEventListener('mousedown', onPointerDown);
        window.addEventListener('mousemove', onPointerMove, { passive: true });
        window.addEventListener('mouseup', onPointerUp);

        canvas.addEventListener('touchstart', onPointerDown, { passive: true });
        canvas.addEventListener('touchmove', onPointerMove, { passive: true });
        window.addEventListener('touchend', onPointerUp);
        canvas.addEventListener('wheel', onWheel, { passive: false });

        // Resize Observer
        const resizeObserver = new ResizeObserver(() => {
            const newW = container.clientWidth || 500;
            const newH = container.clientHeight || 260;
            camera.aspect = newW / newH;
            camera.updateProjectionMatrix();
            renderer.setSize(newW, newH);
        });
        resizeObserver.observe(container);

        // Bind interactive UI buttons
        const prevBtn = document.getElementById('btnPrev3D');
        const nextBtn = document.getElementById('btnNext3D');
        const autoSpinBtn = document.getElementById('btnToggleAutoRotate');
        const resetViewBtn = document.getElementById('btnResetView3D');

        if (prevBtn) prevBtn.addEventListener('click', () => window.prevCatalogProduct3D());
        if (nextBtn) nextBtn.addEventListener('click', () => window.nextCatalogProduct3D());
        if (autoSpinBtn) autoSpinBtn.addEventListener('click', () => window.toggleAutoRotate3D());
        if (resetViewBtn) resetViewBtn.addEventListener('click', () => window.resetCamera3D());

        // 7. Render Loop
        const clock = new THREE.Clock();

        function animate() {
            requestAnimationFrame(animate);

            const elapsed = clock.getElapsedTime();

            // Auto-rotation if enabled and not actively dragging
            if (isAutoRotating && !isDragging) {
                targetRotationY += 0.004;
                rotationVelocity.y *= 0.95;
                rotationVelocity.x *= 0.95;
            }

            // Smooth interpolation
            showcaseGroup.rotation.y += (targetRotationY + mouseParallax.x - showcaseGroup.rotation.y) * 0.07;
            showcaseGroup.rotation.x += (targetRotationX + mouseParallax.y - showcaseGroup.rotation.x) * 0.07;

            // Breathing floating elevation
            showcaseGroup.position.y = -0.65 + Math.sin(elapsed * 1.6) * 0.025;

            // Subtle moving specular light for realistic fabric sheen
            specularHighlight.position.x = Math.sin(elapsed * 1.2) * 1.5;
            specularHighlight.position.y = 1.6 + Math.cos(elapsed * 0.9) * 0.6;

            // Update floating sparkle particles
            const positions = particleGeo.attributes.position.array;
            for (let i = 0; i < particleCount; i++) {
                positions[i * 3 + 1] += pSpeeds[i];
                if (positions[i * 3 + 1] > 2.5) {
                    positions[i * 3 + 1] = -1.1;
                }
            }
            particleGeo.attributes.position.needsUpdate = true;
            particles.rotation.y = elapsed * 0.02;

            renderer.render(scene, camera);
        }

        animate();
    }

    // Load Texture for a Given Product Index
    function loadProductTexture(index) {
        if (!productsList || productsList.length === 0) return;
        index = (index + productsList.length) % productsList.length;
        currentProductIndex = index;

        const prod = productsList[index];
        const imageUrl = prod.image_url;

        // Texture caching
        if (textureCache.has(imageUrl)) {
            applyTexture(textureCache.get(imageUrl), prod);
        } else {
            textureLoader.load(
                imageUrl,
                function (tex) {
                    if (THREE.sRGBEncoding) tex.encoding = THREE.sRGBEncoding;
                    tex.generateMipmaps = true;
                    tex.minFilter = THREE.LinearMipmapLinearFilter;
                    tex.magFilter = THREE.LinearFilter;
                    tex.anisotropy = 16;
                    textureCache.set(imageUrl, tex);
                    applyTexture(tex, prod);
                },
                undefined,
                function () {
                    // Fallback to generated canvas texture
                    const fallbackTex = createDefaultTexture(prod.name);
                    textureCache.set(imageUrl, fallbackTex);
                    applyTexture(fallbackTex, prod);
                }
            );
        }

        updateOverlayUI(prod, index);
    }

    function applyTexture(texture, prod) {
        if (!canvasMaterial) return;
        canvasMaterial.map = texture;
        canvasMaterial.needsUpdate = true;

        // Smooth spin flare to feature newly loaded item
        targetRotationY += 0.35;
        targetRotationX = 0.05;
    }

    function updateOverlayUI(prod, index) {
        // Update product info overlay on 3D stage
        const thumb = document.getElementById('stage3DThumb');
        const name = document.getElementById('stage3DName');
        const price = document.getElementById('stage3DPrice');
        const tag = document.getElementById('stage3DTag');
        const counter = document.getElementById('prod3DCounter');

        if (thumb) thumb.src = prod.image_url;
        if (name) name.textContent = prod.name;
        if (price) price.textContent = prod.price_formatted || ('₹' + prod.price);
        if (tag) tag.textContent = prod.category_name || 'Haute Couture';
        if (counter) counter.textContent = (index + 1) + ' / ' + productsList.length;

        // Highlight matching table row
        document.querySelectorAll('#productsTable tbody tr').forEach(row => {
            row.classList.remove('active-3d-row');
        });
        const activeRow = document.querySelector(`#productsTable tbody tr[data-prod-id="${prod.id}"]`);
        if (activeRow) {
            activeRow.classList.add('active-3d-row');
        }

        // Highlight matching grid card
        document.querySelectorAll('.lux-grid-card').forEach(card => {
            card.classList.remove('active-3d-card');
        });
        const activeCard = document.querySelector(`.lux-grid-card[data-id="${prod.id}"]`);
        if (activeCard) {
            activeCard.classList.add('active-3d-card');
        }
    }

    // ==========================================
    // Public Global API for Page Interactions
    // ==========================================
    window.selectCatalogProduct3D = function (productId) {
        const foundIdx = productsList.findIndex(p => parseInt(p.id, 10) === parseInt(productId, 10));
        if (foundIdx !== -1) {
            loadProductTexture(foundIdx);

            // Smooth scroll up to showcase if desired
            const stage = document.getElementById('catalog3DStage');
            if (stage && window.scrollY > 300) {
                stage.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
    };

    window.nextCatalogProduct3D = function () {
        loadProductTexture(currentProductIndex + 1);
    };

    window.prevCatalogProduct3D = function () {
        loadProductTexture(currentProductIndex - 1);
    };

    window.toggleAutoRotate3D = function () {
        isAutoRotating = !isAutoRotating;
        const icon = document.getElementById('rotateIcon');
        if (icon) {
            icon.className = isAutoRotating ? 'fas fa-pause' : 'fas fa-play';
        }
    };

    window.resetCamera3D = function () {
        targetRotationY = 0;
        targetRotationX = 0;
        baseCameraDistance = 6.8;
        if (camera) camera.position.set(0, 0.35, baseCameraDistance);
    };

    // Auto-init on DOM Ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCatalog3DModel);
    } else {
        initCatalog3DModel();
    }
})();
