<?php
session_start();
// Lấy ID người dùng để lưu điểm (nếu có)
$current_user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Flappy Math - Bay Cao Trí Tuệ</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap');
        @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap');

        body {
            margin: 0;
            padding: 0;
            background-color: #70c5ce; /* Bầu trời Flappy Bird */
            font-family: 'Press Start 2P', cursive;
            overflow: hidden;
            touch-action: none;
            user-select: none;
        }

        #game-container {
            position: relative;
            width: 100vw;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        canvas {
            display: block;
            border: 2px solid #000;
            background: #70c5ce;
            box-shadow: 0 0 20px rgba(0,0,0,0.2);
        }

        /* UI Overlays */
        .modal {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(255, 255, 255, 0.95);
            border: 4px solid #553c2a;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            width: 90%;
            max-width: 400px;
            z-index: 100;
            box-shadow: 0 10px 0 #3b2a1e;
        }

        .hidden { display: none !important; }

        .btn {
            background: #eab308;
            border: 2px solid #000;
            color: #000;
            padding: 15px 30px;
            font-family: 'Press Start 2P', cursive;
            font-size: 16px;
            cursor: pointer;
            box-shadow: 0 4px 0 #000;
            margin-top: 10px;
            transition: transform 0.1s;
        }
        .btn:active { transform: translateY(4px); box-shadow: 0 0 0 #000; }

        /* Quiz UI */
        .quiz-font { font-family: 'Roboto', sans-serif; }
        .option-btn {
            width: 100%;
            background: #fff;
            border: 2px solid #333;
            padding: 12px;
            margin: 5px 0;
            border-radius: 8px;
            text-align: left;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.2s;
        }
        .option-btn:hover { background: #f0f0f0; }

        /* Score Display */
        #score-board {
            position: absolute;
            top: 10%;
            left: 50%;
            transform: translateX(-50%);
            font-size: 40px;
            color: white;
            text-shadow: 2px 2px 0 #000;
            z-index: 10;
            pointer-events: none;
        }

        #notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #fff;
            padding: 10px;
            border-radius: 5px;
            font-family: 'Roboto', sans-serif;
            font-size: 12px;
            display: none;
            z-index: 200;
        }
    </style>
</head>
<body>

    <div id="game-container">
        <canvas id="gameCanvas"></canvas>
        
        <div id="score-board">0</div>
        
        <!-- Start Screen -->
        <div id="start-screen" class="modal">
            <h1 class="text-2xl text-yellow-600 mb-4" style="line-height: 1.5;">FLAPPY<br>MATH</h1>
            <p class="text-gray-600 text-xs quiz-font mb-4">
                Nhấn để bay.<br>
                Gặp cửa 🔒 -> Trả lời câu hỏi để phá hủy nó!
            </p>
            <div id="loading" class="text-sm">Đang tải câu hỏi...</div>
            <button id="start-btn" class="btn hidden" onclick="Game.start()">CHƠI NGAY</button>
        </div>

        <!-- Quiz Modal -->
        <div id="quiz-popup" class="modal hidden" style="border-color: #2563eb;">
            <h2 class="text-lg text-blue-600 mb-2 quiz-font font-bold">CỬA KHÓA! 🔒</h2>
            <div class="bg-gray-100 p-3 rounded mb-3 border border-gray-300">
                <span id="quiz-question" class="quiz-font text-lg font-bold text-gray-800">...</span>
            </div>
            <div id="quiz-options" class="quiz-font text-sm"></div>
        </div>

        <!-- Game Over Screen -->
        <div id="game-over-screen" class="modal hidden" style="border-color: #dc2626;">
            <h1 class="text-2xl text-red-600 mb-2">GAME OVER</h1>
            <div class="bg-yellow-100 p-4 rounded mb-4 border border-yellow-400">
                <p class="text-sm quiz-font text-gray-700">Điểm của bạn</p>
                <p id="final-score" class="text-3xl mt-2">0</p>
            </div>
            <button class="btn" style="background:#fff;" onclick="Game.reset()">CHƠI LẠI</button>
            <br><br>
             <div class="back-home">
            <a href="study.php" class="hover:underline hover:text-yellow-200">⬅ Về nhà</a>
        </div>
        </div>
        
        <div id="notification"></div>
    </div>

    <script>
        // --- CẤU HÌNH ---
        const CONFIG = {
            USER_ID: <?php echo $current_user_id; ?>, 
            API_SAVE: 'save_game_score.php',
            API_QUESTIONS: 'get_game_questions.php',
            GAME_TYPE_ID: 2, // ID CỦA FLAPPY MATH LÀ 2
            GRAVITY: 0.1,
            JUMP: 5,
            PIPE_SPEED: 1,
            PIPE_SPAWN_RATE: 300, // Frames
            PIPE_GAP: 300 // Khoảng cách giữa ống trên/dưới
        };

        // --- MODULE ÂM THANH (Mô phỏng) ---
        const AudioSys = {
            playJump() { /* Thêm âm thanh nếu cần */ },
            playScore() { /* Thêm âm thanh nếu cần */ },
            playCrash() { /* Thêm âm thanh nếu cần */ }
        };

        // --- MODULE CÂU HỎI ---
        const QuizManager = {
            data: [],
            active: false,
            
            async init() {
                try {
                    const res = await fetch(CONFIG.API_QUESTIONS);
                    const json = await res.json();
                    if(json && json.length > 0) this.data = json;
                    else this.data = [{q: "1+1=?", options:["1","2","3","4"], correct:1}];
                    
                    document.getElementById('loading').classList.add('hidden');
                    document.getElementById('start-btn').classList.remove('hidden');
                } catch(e) {
                    this.data = [{q: "1+1=?", options:["1","2","3","4"], correct:1}];
                    document.getElementById('loading').classList.add('hidden');
                    document.getElementById('start-btn').classList.remove('hidden');
                }
            },

            show(pipeId, callbackSuccess, callbackFail) {
                this.active = true;
                const q = this.data[Math.floor(Math.random() * this.data.length)];
                
                document.getElementById('quiz-question').innerText = q.q;
                const optDiv = document.getElementById('quiz-options');
                optDiv.innerHTML = '';
                
                q.options.forEach((opt, idx) => {
                    const btn = document.createElement('div');
                    btn.className = 'option-btn';
                    btn.innerText = opt;
                    btn.onclick = () => {
                        if(idx === q.correct) {
                            this.close();
                            callbackSuccess(pipeId);
                        } else {
                            this.close();
                            callbackFail();
                        }
                    };
                    optDiv.appendChild(btn);
                });
                
                document.getElementById('quiz-popup').classList.remove('hidden');
            },
            
            close() {
                document.getElementById('quiz-popup').classList.add('hidden');
                this.active = false;
            }
        };

        // --- GAME ENGINE ---
        const Game = {
            canvas: document.getElementById('gameCanvas'),
            ctx: null,
            width: 0,
            height: 0,
            frames: 0,
            score: 0,
            loopId: null,
            state: 'START', // START, PLAYING, QUIZ, OVER

            bird: { x: 50, y: 150, w: 34, h: 24, velocity: 0, rotation: 0 },
            pipes: [], // Mảng chứa các ống

            init() {
                this.ctx = this.canvas.getContext('2d');
                this.resize();
                window.addEventListener('resize', () => this.resize());
                
                // Controls
                window.addEventListener('keydown', (e) => {
                    if(e.code === 'Space') this.flap();
                });
                this.canvas.addEventListener('touchstart', (e) => {
                    e.preventDefault();
                    this.flap();
                });
                this.canvas.addEventListener('mousedown', (e) => {
                    this.flap();
                });

                QuizManager.init();
                this.loop();
            },

            resize() {
                this.width = window.innerWidth > 480 ? 480 : window.innerWidth;
                this.height = window.innerHeight;
                this.canvas.width = this.width;
                this.canvas.height = this.height;
            },

            start() {
                document.getElementById('start-screen').classList.add('hidden');
                this.resetVariables();
                this.state = 'PLAYING';
            },

            resetVariables() {
                this.bird.y = this.height / 2;
                this.bird.velocity = 0;
                this.bird.rotation = 0;
                this.pipes = [];
                this.score = 0;
                this.frames = 0;
                document.getElementById('score-board').innerText = 0;
            },

            reset() {
                document.getElementById('game-over-screen').classList.add('hidden');
                this.start();
            },

            flap() {
                if(this.state !== 'PLAYING') return;
                this.bird.velocity = -CONFIG.JUMP;
                AudioSys.playJump();
            },

            update() {
                if(this.state !== 'PLAYING') return;

                // Bird Physics
                this.bird.velocity += CONFIG.GRAVITY;
                this.bird.y += this.bird.velocity;

                // Rotation based on velocity
                if(this.bird.velocity < 0) this.bird.rotation = -25 * Math.PI / 180;
                else {
                    this.bird.rotation += 2 * Math.PI / 180;
                    if(this.bird.rotation > 90 * Math.PI / 180) this.bird.rotation = 90 * Math.PI / 180;
                }

                // Floor/Ceiling Collision
                if(this.bird.y + this.bird.h >= this.height - 20 || this.bird.y < 0) {
                    this.gameOver();
                }

                // Pipe Logic
                this.managePipes();
                this.checkCollisions();

                this.frames++;
            },

            managePipes() {
                // Spawn Pipe
                if(this.frames % CONFIG.PIPE_SPAWN_RATE === 0) {
                    const topY = Math.random() * (this.height - CONFIG.PIPE_GAP - 100) + 50; // Random height
                    
                    // 30% cơ hội xuất hiện cổng câu hỏi
                    const isQuestion = Math.random() < 0.3; 

                    this.pipes.push({
                        x: this.width,
                        y: topY, // Bottom edge of top pipe
                        w: 52,
                        h: this.height, // Chiều cao vẽ giả lập
                        passed: false,
                        type: isQuestion ? 'QUESTION' : 'NORMAL',
                        id: Date.now() // Unique ID
                    });
                }

                // Move & Remove Pipes
                for(let i = 0; i < this.pipes.length; i++) {
                    let p = this.pipes[i];
                    p.x -= CONFIG.PIPE_SPEED;

                    // Remove if off screen
                    if(p.x + p.w < 0) {
                        this.pipes.shift();
                        i--;
                    }
                }
            },

            checkCollisions() {
                const b = this.bird;
                
                for(let i = 0; i < this.pipes.length; i++) {
                    let p = this.pipes[i];
                    
                    // Vùng va chạm ống TRÊN
                    let topPipeRect = { x: p.x, y: 0, w: p.w, h: p.y };
                    // Vùng va chạm ống DƯỚI
                    let bottomPipeRect = { x: p.x, y: p.y + CONFIG.PIPE_GAP, w: p.w, h: this.height - (p.y + CONFIG.PIPE_GAP) };
                    
                    // Cổng câu hỏi: Vẽ một cái cửa chặn ở giữa luôn
                    let gateRect = null;
                    if (p.type === 'QUESTION') {
                        gateRect = { x: p.x, y: p.y, w: p.w, h: CONFIG.PIPE_GAP };
                    }

                    // Check va chạm
                    if (
                        this.rectIntersect(b.x, b.y, b.w, b.h, topPipeRect.x, topPipeRect.y, topPipeRect.w, topPipeRect.h) ||
                        this.rectIntersect(b.x, b.y, b.w, b.h, bottomPipeRect.x, bottomPipeRect.y, bottomPipeRect.w, bottomPipeRect.h)
                    ) {
                        this.gameOver();
                    }

                    // Check va chạm Cổng câu hỏi
                    if (p.type === 'QUESTION' && gateRect) {
                        if (this.rectIntersect(b.x, b.y, b.w, b.h, gateRect.x, gateRect.y, gateRect.w, gateRect.h)) {
                            this.triggerQuiz(p.id);
                        }
                    }

                    // Tính điểm (khi vượt qua tâm ống)
                    if(p.type === 'NORMAL' && !p.passed && b.x > p.x + p.w) {
                        this.score++;
                        p.passed = true;
                        document.getElementById('score-board').innerText = this.score;
                        AudioSys.playScore();
                    }
                }
            },

            triggerQuiz(pipeId) {
                this.state = 'QUIZ'; // Pause game loop
                
                QuizManager.show(pipeId, 
                    // Success Callback
                    (pid) => {
                        // Tìm và xóa cái ống đó
                        const idx = this.pipes.findIndex(p => p.id === pid);
                        if(idx !== -1) {
                            this.pipes.splice(idx, 1); // Ống biến mất!
                            this.score += 5; // Cộng nhiều điểm hơn
                            document.getElementById('score-board').innerText = this.score;
                        }
                        this.state = 'PLAYING'; // Resume
                    }, 
                    // Fail Callback
                    () => {
                        this.gameOver();
                    }
                );
            },

            rectIntersect(x1, y1, w1, h1, x2, y2, w2, h2) {
                return x2 < x1 + w1 && x2 + w2 > x1 && y2 < y1 + h1 && y2 + h2 > y1;
            },

            draw() {
                // Background (Sky)
                this.ctx.fillStyle = "#70c5ce";
                this.ctx.fillRect(0, 0, this.width, this.height);

                // Ground (Simple rect)
                this.ctx.fillStyle = "#ded895";
                this.ctx.fillRect(0, this.height - 20, this.width, 20);
                this.ctx.fillStyle = "#73bf2e";
                this.ctx.fillRect(0, this.height - 20, this.width, 4);

                // Draw Pipes
                for(let i = 0; i < this.pipes.length; i++) {
                    let p = this.pipes[i];
                    
                    this.ctx.fillStyle = "#73bf2e"; // Green pipe
                    this.ctx.strokeStyle = "#553c2a";
                    this.ctx.lineWidth = 2;

                    // Top Pipe
                    this.ctx.fillRect(p.x, 0, p.w, p.y);
                    this.ctx.strokeRect(p.x, 0, p.w, p.y);

                    // Bottom Pipe
                    let botY = p.y + CONFIG.PIPE_GAP;
                    this.ctx.fillRect(p.x, botY, p.w, this.height - botY);
                    this.ctx.strokeRect(p.x, botY, p.w, this.height - botY);

                    // Special Gate for Question
                    if(p.type === 'QUESTION') {
                        // Draw Gate/Door in the gap
                        this.ctx.fillStyle = "#eab308"; // Gold door
                        this.ctx.fillRect(p.x + 4, p.y, p.w - 8, CONFIG.PIPE_GAP);
                        
                        // Icon Lock
                        this.ctx.fillStyle = "#000";
                        this.ctx.font = "20px Arial";
                        this.ctx.fillText("🔒", p.x + 14, p.y + CONFIG.PIPE_GAP/2 + 8);
                    }
                }

                // Draw Bird
                this.ctx.save();
                this.ctx.translate(this.bird.x + this.bird.w/2, this.bird.y + this.bird.h/2);
                this.ctx.rotate(this.bird.rotation);
                
                // Bird Body (Yellow Ellipse)
                this.ctx.fillStyle = "#facc15";
                this.ctx.beginPath();
                this.ctx.ellipse(0, 0, this.bird.w/2, this.bird.h/2, 0, 0, Math.PI*2);
                this.ctx.fill();
                this.ctx.stroke();

                // Eye
                this.ctx.fillStyle = "#fff";
                this.ctx.beginPath();
                this.ctx.arc(8, -6, 6, 0, Math.PI*2);
                this.ctx.fill();
                this.ctx.stroke();
                this.ctx.fillStyle = "#000";
                this.ctx.beginPath();
                this.ctx.arc(10, -6, 2, 0, Math.PI*2);
                this.ctx.fill();

                // Beak
                this.ctx.fillStyle = "#f97316";
                this.ctx.beginPath();
                this.ctx.moveTo(8, 2);
                this.ctx.lineTo(16, 6);
                this.ctx.lineTo(8, 10);
                this.ctx.fill();
                this.ctx.stroke();

                this.ctx.restore();
            },

            loop() {
                this.update();
                this.draw();
                this.loopId = requestAnimationFrame(() => this.loop());
            },

            gameOver() {
                this.state = 'OVER';
                AudioSys.playCrash();
                document.getElementById('final-score').innerText = this.score;
                document.getElementById('game-over-screen').classList.remove('hidden');
                
                this.saveScore();
            },

            saveScore() {
                if (CONFIG.USER_ID <= 0) return;
                
                const notif = document.getElementById('notification');
                notif.innerText = "Đang lưu điểm...";
                notif.style.display = 'block';

                fetch(CONFIG.API_SAVE, {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ 
                        user_id: CONFIG.USER_ID, 
                        score: this.score, 
                        level: 1, // Game này vô tận, mặc định level 1
                        game_type_id: CONFIG.GAME_TYPE_ID // Gửi ID của Flappy
                    })
                }).then(r=>r.json()).then(d=>{
                    notif.innerText = "Đã lưu điểm!";
                    setTimeout(() => notif.style.display = 'none', 2000);
                });
            }
        };

        // Run
        Game.init();
    </script>
</body>
</html>