<!DOCTYPE html>
<html>

<head>
    <title>zen seed - Biomechanical Retrieval</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@100;300;400;700&family=Metal+Mania&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/gh/RikkaApps/fonts@main/cubic-11/style.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/website_p01.css">
    <script src="https://unpkg.com/hydra-synth"></script>
</head>

<body>
    <canvas id="hydra-canvas"></canvas>

    <div id="custom-pointer">
        <svg width="28" height="28" viewBox="0 0 24 24">
            <path d="M2 2L22 10L12 12L10 22L2 2Z" fill="#ff0000" stroke="#000" stroke-width="0.5" />
        </svg>
    </div>

    <div id="overlay-ui"></div>

    <div id="page-landing">
        <div id="enter-trigger" class="main-enter ui-base">ENTER</div>
    </div>

    <div id="page-about" class="ui-base">
        <div class="about-container">
            <div class="about-story">
                <h1 class="origin-title">// 存在主義與自我重塑</h1>
                <p>在無盡的神經系統中，意識被重新編碼。這是關於存在美學的重新校準。當聲音成為身分，當工業殘骸與生物組織縫合，我們在冷光的頻率中尋找肉身消散後的餘溫。</p>
                <p>這是一個關於「異化」的實驗場，記錄著從數位噪聲中提取的靈魂碎片。</p>
                <div class="back-to-main" onclick="closeAbout()">[ Return to System ]</div>
            </div>
        </div>
    </div>

    <div id="page-main">
        <div class="site-logo" id="site-logo-btn">zen seed</div>
        <nav class="main-nav ui-base navbar navbar-expand">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link p-0" href="#about-section">
                        about <span class="sub-text">( 系統起源 )</span>
                    </a>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle p-0" href="#" role="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                        digital music <span class="sub-text">( 神經音景 )</span>
                    </a>
                    <ul class="dropdown-menu">
                        <li class="nav-item dropend">
                            <a class="dropdown-item dropdown-toggle" href="#" data-bs-toggle="dropdown">
                                [ 錐體 ] »
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="#">[ 神經系統 ]</a></li>
                                <li><a class="dropdown-item" href="#">[ 腦幹 ]</a></li>
                            </ul>
                        </li>
                        <li><a class="dropdown-item" href="#">[ 頭殼 ]</a></li>
                        <li><a class="dropdown-item" href="#">[ 軀幹 ]</a></li>
                    </ul>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle p-0" href="#" role="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                        visual style <span class="sub-text">( 生化檔案庫 )</span>
                    </a>
                    <ul class="dropdown-menu">
                        <li class="nav-item dropend">
                            <a class="dropdown-item dropdown-toggle" href="#" data-bs-toggle="dropdown">
                                [ 錐體 ] »
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="#">[ 神經系統 ]</a></li>
                                <li><a class="dropdown-item" href="#">[ 腦幹 ]</a></li>
                            </ul>
                        </li>
                        <li><a class="dropdown-item" href="#">[ 頭殼 ]</a></li>
                        <li><a class="dropdown-item" href="#">[ 軀幹 ]</a></li>
                    </ul>
                </li>
            </ul>
        </nav>

        <section class="hero-section">
            <div class="placeholder-box hero-fullbleed">
                <img src="images/001.jpg" class="bio-img-fill" alt="existence reconstruction">

                <div class="scanline-overlay"></div>
                <div class="monitor-vignette"></div>

                <div class="monitor-ui ui-top-left">
                    <div class="hero-label ui-base">
                        <span class="main-title-text">enter frequency</span>
                        <span class="sub-text">( 神經校準 )</span>
                    </div>
                    <div class="system-status">// SYSTEM_STATUS: ACTIVE</div>
                </div>

                <div class="monitor-ui ui-top-right">
                    <span class="rec-dot"></span>
                    <span class="rec-text" id="recTimer">REC [00:44:44]</span>
                </div>

                <div class="monitor-ui ui-bottom-left">LOC_ID: ZONE-04</div>
                <div class="monitor-ui ui-bottom-right">BUFFERING 99.0%</div>
            </div>
            <div class="img-caption">// 意識鑲嵌：掃描肉體剩餘百分比</div>
        </section>

        <div class="content-container">

            <div class="section-module col-12">
                <div class="section-title">
                    <span class="main-title-text">visual concept</span>
                    <span class="sub-text">( 生化檔案庫 )</span>
                </div>

                <div class="placeholder-box frame-lg">
                    <div id="visualCarousel" class="carousel slide" data-bs-ride="carousel">
                        <div class="carousel-indicators">
                            <button type="button" data-bs-target="#visualCarousel" data-bs-slide-to="0" class="active"></button>
                            <button type="button" data-bs-target="#visualCarousel" data-bs-slide-to="1"></button>
                            <button type="button" data-bs-target="#visualCarousel" data-bs-slide-to="2"></button>
                        </div>

                        <div class="carousel-inner">
                            <div class="carousel-item active" data-bs-interval="5000">
                                <img src="images/002.jpg" class="d-block w-100 bio-img-fill" alt="slide 1">
                            </div>
                            <div class="carousel-item" data-bs-interval="5000">
                                <img src="images/005.jpg" class="d-block w-100 bio-img-fill" alt="slide 2">
                            </div>
                            <div class="carousel-item" data-bs-interval="5000">
                                <img src="images/006.jpg" class="d-block w-100 bio-img-fill" alt="slide 3">
                            </div>
                        </div>
                        <button class="carousel-control-prev" type="button" data-bs-target="#visualCarousel" data-bs-slide="prev">
                            <span class="carousel-control-prev-icon"></span>
                        </button>
                        <button class="carousel-control-next" type="button" data-bs-target="#visualCarousel" data-bs-slide="next">
                            <span class="carousel-control-next-icon"></span>
                        </button>
                    </div>
                    <div class="scanline-overlay"></div>
                </div>
                <div class="img-caption">// 硬體擴充：外星金屬軀幹與神經接口檢測</div>
            </div>


            <div class="section-module col-7">
                <div class="section-title">
                    <span class="main-title-text">sound reference</span>
                    <span class="sub-text">( 運轉頻率 )</span>
                </div>

                <div class="placeholder-box frame-md sound-ref">
                    <img src="images/003.jpg" class="bio-img-fill" alt="neural calibration">
                    <div class="scanline-overlay"></div>
                </div>
                <div class="img-caption">// 將無形意識鑲嵌進生化骨幹</div>
            </div>

            <div class="section-module col-5 col-offset-top">
                <div class="section-title">
                    <span class="main-title-text">archive</span>
                    <span class="sub-text">( 實驗體日誌 )</span>
                </div>

                <div class="placeholder-box frame-md archive-box">
                    <img src="images/004.jpg" class="bio-img-fill" alt="subject log">
                    <div class="scanline-overlay"></div>
                </div>
                <div class="img-caption">// 記錄意識脫離肉體後狀態</div>
            </div>

            <div class="col-12 soul-quote">
                <p>"sound is how i build identity"</p>
            </div>

            <div class="col-12 pricing-section ui-base">
                <div class="pricing-grid">
                    <div class="price-card">
                        <div class="price-title">free</div>
                        <div class="placeholder-box price-placeholder frame-sm">
                            <img src="product_img/軀幹/體6.jpg" class="bio-img-fill" alt="lvl 01 preview">
                            <div class="scanline-overlay"></div>
                            <div class="frame-metadata">LVL_01</div>
                        </div>
                        <div class="sys-status">[ view ]</div>
                        <span class="price-chn">( 免費內容 )</span>
                    </div>
                    <div class="price-card">
                        <div class="price-title">support</div>
                        <div class="placeholder-box price-placeholder frame-sm">
                            <img src="product_img/錐體/神經系統1.jpg" class="bio-img-fill" alt="lvl 02 preview">
                            <div class="scanline-overlay"></div>
                            <div class="frame-metadata">LVL_02</div>
                        </div>
                        <div class="sys-status">[ join ]</div>
                        <span class="price-chn">( 支持者限定 )</span>
                    </div>
                    <div class="price-card">
                        <div class="price-title">premium</div>
                        <div class="placeholder-box price-placeholder frame-sm">
                            <img src="product_img/頭殼/頭2.jpg" class="bio-img-fill" alt="lvl 03 preview">
                            <div class="scanline-overlay"></div>
                            <div class="frame-metadata">LVL_03</div>
                        </div>
                        <div class="sys-status">[ enter ]</div>
                        <span class="price-chn">( 深度企劃 )</span>
                    </div>
                </div>
            </div>

            <div class="exit-wrapper col-12">
                <div class="exit-btn ui-base" onclick="goBack()">[ Exit System ]</div>
            </div>

            <footer class="main-footer ui-base col-12">
                <span class="footer-item">read more</span>
                <span class="footer-item">zen_seed@gmail.com</span>
                <span class="footer-item">subscribe</span>
            </footer>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script type="importmap">
        {
            "imports": {
                "three": "https://unpkg.com/three@0.160.0/build/three.module.js",
                "three/addons/": "https://unpkg.com/three@0.160.0/examples/jsm/"
            }
        }
    </script>

    <script type="module">
        import * as THREE from 'three';
        import {
            OrbitControls
        } from 'three/addons/controls/OrbitControls.js';
        import {
            EffectComposer
        } from 'three/addons/postprocessing/EffectComposer.js';
        import {
            RenderPass
        } from 'three/addons/postprocessing/RenderPass.js';
        import {
            ShaderPass
        } from 'three/addons/postprocessing/ShaderPass.js';

        // ── Hydra 初始化 ──
        const hc = document.getElementById('hydra-canvas');
        hc.width  = window.innerWidth  / 2;
        hc.height = window.innerHeight / 2;

        const hydra = new Hydra({
            canvas: hc,
            detectAudio: false,
            enableWebcam: false,
            makeGlobal: false
        });
        const h = hydra.synth;

        function playBiomechanicalNoise() {
            h.hush();
            h.osc(5, 0.1)
                .modulate(h.noise(6), 0.22)
                .diff(h.o0)
                .modulateScrollY(h.osc(2).modulate(h.osc().rotate(), 0.11))
                .scale(0.72)
                .color(1.2, 0, 0)
                .contrast(1.5)
                .brightness(-0.2)
                .contrast(1)
                .out(h.o0);
            h.render(h.o0);
        }

        // ── Three.js 初始化 ──
        const scene = new THREE.Scene();
        const bodyEnv = new THREE.TextureLoader().load('images/005jsff.png');
        bodyEnv.mapping  = THREE.EquirectangularReflectionMapping;
        scene.background = bodyEnv;
        scene.environment = bodyEnv;

        const camera = new THREE.PerspectiveCamera(65, window.innerWidth / window.innerHeight, 1, 10000);
        camera.position.set(9, 1, 1);

        const renderer = new THREE.WebGLRenderer({ antialias: true });
        renderer.setSize(window.innerWidth, window.innerHeight);
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        document.body.appendChild(renderer.domElement);

        const composer = new EffectComposer(renderer);
        composer.addPass(new RenderPass(scene, camera));

        const pulsePass = new ShaderPass({
            uniforms: {
                tDiffuse: { value: null },
                uTime:    { value: 0 }
            },
            vertexShader:   `varying vec2 vUv; void main() { vUv = uv; gl_Position = projectionMatrix * modelViewMatrix * vec4(position,1.0); }`,
            fragmentShader: `uniform sampler2D tDiffuse; uniform float uTime; varying vec2 vUv;
                void main() {
                    float pulse = (sin(uTime * 2.0) + 1.0) * 0.05;
                    gl_FragColor = vec4(texture2D(tDiffuse, vUv).rgb + pulse, 1.0);
                }`
        });
        composer.addPass(pulsePass);

        const controls = new OrbitControls(camera, renderer.domElement);
        controls.autoRotate      = true;
        controls.autoRotateSpeed = 0.5;
        controls.enableDamping   = true;

        // ── 頁面切換 ──
        const enterTrigger = document.getElementById('enter-trigger');
        const pageLanding  = document.getElementById('page-landing');
        const pageMain     = document.getElementById('page-main');
        const pointer      = document.getElementById('custom-pointer');
        const pageAbout    = document.getElementById('page-about');
        const aboutBtn     = document.querySelector('a[href="#about-section"]');

        function enterMain() {
            pageLanding.style.display = 'none';
            pageMain.style.display    = 'block';
            controls.autoRotate       = false;
            hc.style.display          = 'block';
            playBiomechanicalNoise();
        }

        enterTrigger.addEventListener('click', () => {
            history.pushState({ page: 'main' }, '', '#main');
            pageAbout.style.display = 'none';
            enterMain();
        });

        window.addEventListener('popstate', (e) => {
            if (!e.state || e.state.page !== 'main') goBack();
            else enterMain();
        });

        window.goBack = function () {
            pageMain.style.display    = 'none';
            pageLanding.style.display = 'block';
            hc.style.display          = 'none';
            controls.autoRotate       = true;
            history.replaceState(null, '', window.location.pathname);
            if (timerInterval) { clearInterval(timerInterval); timerInterval = null; }
        };

        if (aboutBtn) {
            aboutBtn.addEventListener('click', (e) => {
                e.preventDefault();
                pageMain.style.display  = 'none';
                pageAbout.style.display = 'flex';
                controls.autoRotate     = true;
            });
        }

        window.closeAbout = function () {
            pageAbout.style.display = 'none';
            pageMain.style.display  = 'block';
            controls.autoRotate     = false;
        };

        document.getElementById('site-logo-btn').addEventListener('click', goBack);

        // ── Animate loop（分頁切到背景時暫停）──
        function animate() {
            requestAnimationFrame(animate);
            if (document.hidden) return;
            controls.update();
            pulsePass.uniforms.uTime.value = performance.now() * 0.001;
            composer.render();
        }
        animate();

        window.addEventListener('resize', () => {
            camera.aspect = window.innerWidth / window.innerHeight;
            camera.updateProjectionMatrix();
            renderer.setSize(window.innerWidth, window.innerHeight);
            composer.setSize(window.innerWidth, window.innerHeight);
        });

        window.addEventListener('mousemove', (e) => {
            pointer.style.transform = `translate3d(${e.clientX}px,${e.clientY}px,0)`;
        });

        let timerInterval = null;
        const startMonitorTimer = (startTime) => {
            const el = document.getElementById('recTimer');
            if (!el) return;
            let [hh, mm, ss] = startTime.match(/\d+/g).map(Number);
            let totalSec = hh * 3600 + mm * 60 + ss;
            const fmt = (v) => String(~~v).padStart(2, '0');
            timerInterval = setInterval(() => {
                totalSec++;
                el.textContent = `REC [${[totalSec/3600, (totalSec/60)%60, totalSec%60].map(fmt).join(':')}]`;
                el.style.textShadow = Math.random() > 0.98 ? '1px 0 red' : 'none';
            }, 1000);
        };
        startMonitorTimer('00:24:51');
    </script>

</body>

</html>