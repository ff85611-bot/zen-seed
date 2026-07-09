<?php
$js_bundle = isset($js_bundle) ? $js_bundle : 'full';
?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/hydra-synth" defer></script>
<?php if ($js_bundle === 'lite'): ?>
    <script>
        (function() {
            'use strict';
            var hc = document.getElementById('hydra-canvas');
            var pointer = document.getElementById('custom-pointer');

            // 滑鼠邏輯簡化 (統一用 translate3d 效能最好)
            if (pointer) {
    document.addEventListener('mousemove', function(e) {
        // 第一步：移動位置
        pointer.style.transform = 'translate3d(' + e.clientX + 'px,' + e.clientY + 'px,0)';
        // 第二步：如果是第一次移動，就把它秀出來
        if (pointer.style.opacity !== '1') {
            pointer.style.opacity = '1';
        }
    }, { passive: true });
}

            function startHydra() {
                if (!hc || typeof Hydra === 'undefined') return;
                hc.width = window.innerWidth;
                hc.height = window.innerHeight;
                try {
                    var hydra = new Hydra({ canvas: hc, detectAudio: false, enableWebcam: false, makeGlobal: false });
                    window.h = hydra.synth;
                    var h = window.h;
                    h.hush();

                    // 動畫配方
                    h.osc(5, 0.1).modulate(h.noise(6), 0.22).diff(h.o0)
                        .modulateScrollY(h.osc(2).modulate(h.osc().rotate(), 0.11))
                        .out();

                    // 統一由這裡處理 Resize
                    window.addEventListener('resize', function() {
                        hc.width = window.innerWidth;
                        hc.height = window.innerHeight;
                        if (window.h) window.h.setResolution(window.innerWidth, window.innerHeight);
                    });
                } catch (e) {
                    console.error("視覺系統離線", e);
                }
            }

            // 啟動排程：因 Hydra 以 defer 載入，需等其腳本執行完畢才可呼叫
            // 若 load 事件觸發時 Hydra 尚未就緒，最多重試 20 次（共約 2 秒）
            function tryStartHydra(attempts) {
                if (typeof Hydra !== 'undefined') {
                    startHydra();
                } else if (attempts > 0) {
                    setTimeout(function() { tryStartHydra(attempts - 1); }, 100);
                } else {
                    console.warn('Hydra 視覺系統載入超時');
                }
            }

            if (document.readyState === 'complete') tryStartHydra(20);
            else window.addEventListener('load', function() { tryStartHydra(20); });
        })();
    </script>
<?php else: ?>
    <script type="importmap">
        {"imports":{"three":"https://unpkg.com/three@0.160.0/build/three.module.js","three/addons/":"https://unpkg.com/three@0.160.0/examples/jsm/"}}
    </script>
    <script type="module">
        import * as THREE from 'three';
        import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
        import { EffectComposer } from 'three/addons/postprocessing/EffectComposer.js';
        import { RenderPass } from 'three/addons/postprocessing/RenderPass.js';
        import { ShaderPass } from 'three/addons/postprocessing/ShaderPass.js';

        const hc = document.getElementById('hydra-canvas');

        function startHydraVisuals(canvasElement) {
            if (typeof Hydra === 'undefined') return;
            canvasElement.width = window.innerWidth;
            canvasElement.height = window.innerHeight;
            const hydra = new Hydra({
                canvas: canvasElement,
                detectAudio: false,
                enableWebcam: false,
                makeGlobal: false
            });
            
            // 【修正1】加上這行，外部 resize 事件才能抓到它來重置尺寸！
            window.h = hydra.synth; 
            const h = window.h;
            
            h.hush();
            h.osc(5, 0.1)
                .modulate(h.noise(6), 0.22)
                .diff(h.o0)
                .modulateScrollY(h.osc(2).modulate(h.osc().rotate(), 0.11))
                .scale(0.72)
                .color(1.2, 0, 0)
                .contrast(1.5)
                .brightness(-0.2)
                .out(h.o0);
        }
        if (hc) setTimeout(function() {
            startHydraVisuals(hc);
        }, 100);

        const scene = new THREE.Scene();
        const bodyEnv = new THREE.TextureLoader().load('images/005jsff.png');
        bodyEnv.mapping = THREE.EquirectangularReflectionMapping;
        scene.background = bodyEnv;
        scene.environment = bodyEnv;

        const camera = new THREE.PerspectiveCamera(65, window.innerWidth / window.innerHeight, 1, 10000);
        camera.position.set(9, 1, 1);

        // 【修正2】加上 alpha: true 讓 Three.js 背景變透明，避免蓋死 Hydra，並加上 devicePixelRatio 提升畫質
        const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
        renderer.setSize(window.innerWidth, window.innerHeight);
        renderer.setPixelRatio(window.devicePixelRatio);
        document.body.appendChild(renderer.domElement);

        const composer = new EffectComposer(renderer);
        composer.addPass(new RenderPass(scene, camera));

        const pulsePass = new ShaderPass({
            uniforms: {
                tDiffuse: { value: null },
                uTime: { value: 0 }
            },
            vertexShader: 'varying vec2 vUv; void main() { vUv = uv; gl_Position = projectionMatrix * modelViewMatrix * vec4(position,1.0); }',
            fragmentShader: 'uniform sampler2D tDiffuse; uniform float uTime; varying vec2 vUv; void main() { float pulse = (sin(uTime * 2.0) + 1.0) * 0.05; gl_FragColor = vec4(texture2D(tDiffuse, vUv).rgb + pulse, 1.0); }'
        });
        composer.addPass(pulsePass);

        const controls = new OrbitControls(camera, renderer.domElement);
        controls.autoRotate = true;
        controls.autoRotateSpeed = 0.5;
        controls.enableDamping = true;

        const enterTrigger = document.getElementById('enter-trigger');
        const pageLanding = document.getElementById('page-landing');
        const pageMain = document.getElementById('page-main');
        const pointer = document.getElementById('custom-pointer');
        const pageAbout = document.getElementById('page-about');
        const aboutBtn = document.querySelector('a[href="#about-section"]');

        function enterMain() {
            if (pageLanding) pageLanding.style.display = 'none';
            if (pageMain) pageMain.style.display = 'block';
            controls.autoRotate = false;
            if (hc) hc.style.display = 'block';
            if (typeof window.playBiomechanicalNoise === 'function') window.playBiomechanicalNoise();
        }

        if (enterTrigger && pageLanding && pageMain) {
            enterTrigger.addEventListener('click', function() {
                history.pushState({ page: 'main' }, '', '#main');
                if (pageAbout) pageAbout.style.display = 'none';
                enterMain();
            });
        }

        window.addEventListener('popstate', function(e) {
            if (!e.state || e.state.page !== 'main') window.goBack();
            else enterMain();
        });

        let timerInterval = null;
        window.goBack = function() {
            if (pageMain) pageMain.style.display = 'none';
            if (pageLanding) pageLanding.style.display = 'block';
            if (hc) hc.style.display = 'none';
            controls.autoRotate = true;
            history.replaceState(null, '', window.location.pathname);
            if (timerInterval) {
                clearInterval(timerInterval);
                timerInterval = null;
            }
        };

        if (aboutBtn && pageMain && pageAbout) {
            aboutBtn.addEventListener('click', function(e) {
                e.preventDefault();
                pageMain.style.display = 'none';
                pageAbout.style.display = 'flex';
                controls.autoRotate = true;
            });
        }

        window.closeAbout = function() {
            if (pageAbout) pageAbout.style.display = 'none';
            if (pageMain) pageMain.style.display = 'block';
            controls.autoRotate = false;
        };

        const siteLogoBtn = document.getElementById('site-logo-btn');
        if (siteLogoBtn) siteLogoBtn.addEventListener('click', window.goBack);

        function animate() {
            requestAnimationFrame(animate);
            if (document.hidden) return;
            controls.update();
            pulsePass.uniforms.uTime.value = performance.now() * 0.001;
            composer.render();
        }
        animate();

        // 【修正3】縮放視窗時，Three.js 與 Hydra 必須同時校準！
        window.addEventListener('resize', function() {
            camera.aspect = window.innerWidth / window.innerHeight;
            camera.updateProjectionMatrix();
            renderer.setSize(window.innerWidth, window.innerHeight);
            composer.setSize(window.innerWidth, window.innerHeight);
            
            if (hc) {
                hc.width = window.innerWidth;
                hc.height = window.innerHeight;
                if (window.h) window.h.setResolution(window.innerWidth, window.innerHeight);
            }
        });

        if (pointer) {
            window.addEventListener('mousemove', function(e) {
                pointer.style.transform = 'translate3d(' + e.clientX + 'px,' + e.clientY + 'px,0)';
            }, {
                passive: true
            });
        }

        (function startMonitorTimer(startTime) {
            const el = document.getElementById('recTimer');
            if (!el) return;
            const parts = startTime.match(/\d+/g);
            if (!parts || parts.length < 3) return;
            let totalSec = (+parts[0]) * 3600 + (+parts[1]) * 60 + (+parts[2]);
            const fmt = function(v) {
                return String(~~v).padStart(2, '0');
            };
            timerInterval = setInterval(function() {
                totalSec++;
                el.textContent = 'REC [' + [totalSec / 3600, (totalSec / 60) % 60, totalSec % 60].map(fmt).join(':') + ']';
                el.style.textShadow = Math.random() > 0.98 ? '1px 0 red' : 'none';
            }, 1000);
        })('00:24:51');

        if (location.hash === '#main' && pageLanding && pageMain) {
            history.replaceState({ page: 'main' }, '', '#main');
            enterMain();
        }
    </script>
<?php endif; ?>