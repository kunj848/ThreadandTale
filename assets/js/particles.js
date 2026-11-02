/**
 * Thread & Tale - Interactive 3D Particle Background
 * High-performance HTML5 Canvas with glowing particles & connection lines
 * Zero-dependency / Non-destructive background layer
 */
(function() {
    'use strict';

    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    class ParticleNetwork {
        constructor() {
            this.canvas = null;
            this.ctx = null;
            this.particles = [];
            this.width = window.innerWidth;
            this.height = window.innerHeight;
            this.mouse = { x: -1000, y: -1000, radius: 140 };
            this.animationFrameId = null;
            this.isRunning = false;
            this.init();
        }

        init() {
            this.canvas = document.createElement('canvas');
            this.canvas.className = 'anim-particles-canvas';
            this.ctx = this.canvas.getContext('2d');
            document.body.prepend(this.canvas);

            this.resize();
            this.createParticles();
            this.bindEvents();
            this.start();
        }

        resize() {
            this.width = window.innerWidth;
            this.height = window.innerHeight;
            if (this.canvas) {
                this.canvas.width = this.width;
                this.canvas.height = this.height;
            }
        }

        createParticles() {
            this.particles = [];
            // Responsive particle density
            const isMobile = this.width < 768;
            const isTablet = this.width < 1024;
            const count = isMobile ? 22 : (isTablet ? 45 : 75);

            for (let i = 0; i < count; i++) {
                this.particles.push({
                    x: Math.random() * this.width,
                    y: Math.random() * this.height,
                    vx: (Math.random() - 0.5) * 0.45,
                    vy: (Math.random() - 0.5) * 0.45,
                    size: Math.random() * 2 + 1,
                    depth: Math.random() * 0.8 + 0.2, // 3D depth factor
                    alpha: Math.random() * 0.4 + 0.2
                });
            }
        }

        bindEvents() {
            window.addEventListener('resize', () => {
                this.resize();
                this.createParticles();
            }, { passive: true });

            window.addEventListener('mousemove', (e) => {
                this.mouse.x = e.clientX;
                this.mouse.y = e.clientY;
            }, { passive: true });

            window.addEventListener('mouseout', () => {
                this.mouse.x = -1000;
                this.mouse.y = -1000;
            }, { passive: true });

            // Pause when page visibility is hidden to save GPU / battery
            document.addEventListener('visibilitychange', () => {
                if (document.hidden) {
                    this.stop();
                } else {
                    this.start();
                }
            });
        }

        start() {
            if (!this.isRunning) {
                this.isRunning = true;
                this.animate();
            }
        }

        stop() {
            this.isRunning = false;
            if (this.animationFrameId) {
                cancelAnimationFrame(this.animationFrameId);
                this.animationFrameId = null;
            }
        }

        animate() {
            if (!this.isRunning) return;

            const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
            const baseColor = isDark ? '213, 177, 106' : '182, 134, 32'; // Gold values

            this.ctx.clearRect(0, 0, this.width, this.height);

            for (let i = 0; i < this.particles.length; i++) {
                const p = this.particles[i];

                // 3D parallax drift influenced by depth
                p.x += p.vx * p.depth;
                p.y += p.vy * p.depth;

                // Bounce at edges smoothly
                if (p.x < 0) p.x = this.width;
                if (p.x > this.width) p.x = 0;
                if (p.y < 0) p.y = this.height;
                if (p.y > this.height) p.y = 0;

                // Mouse interaction physics
                const dx = this.mouse.x - p.x;
                const dy = this.mouse.y - p.y;
                const dist = Math.hypot(dx, dy);

                if (dist < this.mouse.radius) {
                    const force = (1 - dist / this.mouse.radius) * 1.5;
                    p.x -= (dx / dist) * force * p.depth;
                    p.y -= (dy / dist) * force * p.depth;
                }

                // Render particle dot with glowing halo
                this.ctx.beginPath();
                this.ctx.arc(p.x, p.y, p.size * p.depth, 0, Math.PI * 2);
                this.ctx.fillStyle = `rgba(${baseColor}, ${p.alpha * p.depth})`;
                this.ctx.shadowBlur = 8 * p.depth;
                this.ctx.shadowColor = `rgba(${baseColor}, 0.5)`;
                this.ctx.fill();
                this.ctx.shadowBlur = 0;

                // Connect particles with subtle lines
                for (let j = i + 1; j < this.particles.length; j++) {
                    const p2 = this.particles[j];
                    const pDist = Math.hypot(p.x - p2.x, p.y - p2.y);
                    const maxDist = 110;

                    if (pDist < maxDist) {
                        const lineAlpha = (1 - pDist / maxDist) * 0.18 * p.depth * p2.depth;
                        this.ctx.beginPath();
                        this.ctx.moveTo(p.x, p.y);
                        this.ctx.lineTo(p2.x, p2.y);
                        this.ctx.strokeStyle = `rgba(${baseColor}, ${lineAlpha})`;
                        this.ctx.lineWidth = 0.8 * p.depth;
                        this.ctx.stroke();
                    }
                }
            }

            this.animationFrameId = requestAnimationFrame(() => this.animate());
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => new ParticleNetwork());
    } else {
        new ParticleNetwork();
    }
})();

