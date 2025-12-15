<?php

session_start();


$current_user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Kho Báu Trí Tuệ</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap');
        @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap');

        body { font-family: 'Press Start 2P', cursive; background-color: #1a1a1a; color: white; overflow: hidden; touch-action: none; }
        .game-grid { display: grid; gap: 2px; background-color: #2d2d2d; border: 4px solid #4a4a4a; border-radius: 8px; box-shadow: 0 0 20px rgba(0,0,0,0.8); }
        .cell { width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; background-color: #333; transition: all 0.1s; position: relative; }
        .wall { background-color: #5c4033; box-shadow: inset 0 0 10px rgba(0,0,0,0.5); background-image: repeating-linear-gradient(45deg, transparent, transparent 10px, rgba(0,0,0,0.1) 10px, rgba(0,0,0,0.1) 20px); }
        .floor { background-color: #262626; }
        .exit { background-color: #262626; opacity: 0.5; }
        .exit.open { opacity: 1; background-color: #4ade80; box-shadow: 0 0 15px #4ade80; }
        .player { z-index: 10; filter: drop-shadow(0 0 5px cyan); transition: transform 0.15s ease-out; }
        .enemy { z-index: 9; filter: drop-shadow(0 0 5px red); transition: transform 0.3s linear; }
        .gem { animation: pulse 1.5s infinite; filter: drop-shadow(0 0 5px gold); }
        @keyframes pulse { 0% { transform: scale(0.9); opacity: 0.8; } 50% { transform: scale(1.1); opacity: 1; } 100% { transform: scale(0.9); opacity: 0.8; } }
        @keyframes shake { 0% { transform: translate(1px, 1px) rotate(0deg); } 10% { transform: translate(-1px, -2px) rotate(-1deg); } 20% { transform: translate(-3px, 0px) rotate(1deg); } 30% { transform: translate(3px, 2px) rotate(0deg); } 40% { transform: translate(1px, -1px) rotate(1deg); } 50% { transform: translate(-1px, 2px) rotate(-1deg); } 60% { transform: translate(-3px, 1px) rotate(0deg); } 70% { transform: translate(3px, 1px) rotate(-1deg); } 80% { transform: translate(-1px, -1px) rotate(1deg); } 90% { transform: translate(1px, 2px) rotate(0deg); } 100% { transform: translate(1px, -2px) rotate(-1deg); } }
        .shake-screen { animation: shake 0.5s; }
        .d-pad-btn { background: rgba(255,255,255,0.1); border: 2px solid rgba(255,255,255,0.2); border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; cursor: pointer; user-select: none; }
        .d-pad-btn:active { background: rgba(255,255,255,0.3); transform: scale(0.95); }
        .modal { background: rgba(20, 20, 20, 0.98); padding: 1.5rem; border: 4px solid gold; text-align: center; pointer-events: auto; border-radius: 1rem; max-width: 95%; width: 400px; box-shadow: 0 0 30px rgba(255, 215, 0, 0.2); }
        .quiz-font { font-family: 'Roboto', sans-serif; }
        .option-btn { background-color: #2d3748; color: white; padding: 12px; border-radius: 8px; border: 2px solid #4a5568; transition: all 0.2s; text-align: left; font-size: 0.9rem; }
        .option-btn:hover { background-color: #4a5568; border-color: #cbd5e0; }
        .option-btn:active { transform: scale(0.98); }
        .hidden { display: none !important; }
        #save-notification { position: fixed; top: 20px; right: 20px; background: rgba(0,0,0,0.8); color: #4ade80; padding: 10px 20px; border-radius: 5px; border-left: 4px solid #4ade80; z-index: 100; transform: translateX(200%); transition: transform 0.3s ease-out; font-family: 'Roboto', sans-serif; font-size: 0.8rem; }
        #save-notification.show { transform: translateX(0); }
        .loader { border: 4px solid #f3f3f3; border-top: 4px solid #eab308; border-radius: 50%; width: 30px; height: 30px; animation: spin 1s linear infinite; margin: 10px auto; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
    </style>
</head>
<body class="h-screen w-screen flex flex-col items-center justify-between bg-stone-900">
    
    <div id="save-notification">Đang lưu điểm...</div>

    <!-- UI: TOP BAR -->
    <div class="w-full bg-stone-800 p-2 flex justify-between items-center border-b-4 border-stone-700 h-16 shrink-0 z-20">
        <div class="text-yellow-400 text-xs md:text-sm">
            <div>CẤP ĐỘ: <span id="level-display" class="text-white">1</span></div>
            <div class="mt-1">ĐIỂM: <span id="score-display" class="text-white">0</span></div>
        </div>
        <div class="text-center">
            <h1 class="text-yellow-500 text-sm md:text-xl tracking-widest uppercase">KHO BÁU TRÍ TUỆ</h1>
        </div>
        <div class="text-cyan-400 text-xs md:text-sm text-right">
            <div>KIM CƯƠNG: <span id="gems-display" class="text-white">0/0</span></div>
            <div class="mt-1">MẠNG: <span id="lives-display" class="text-red-500">❤❤❤</span></div>
        </div>
    </div>

    <!-- UI: GAME AREA -->
    <div id="game-container" class="flex-grow flex items-center justify-center w-full p-2 relative overflow-hidden">
        <div id="grid" class="game-grid"></div>
        
        <!-- Screens -->
        <div id="start-screen" class="modal absolute z-50">
            <h1 class="text-3xl text-yellow-400 mb-4">THỬ THÁCH TRÍ TUỆ</h1>
            <p class="mb-4 text-xs text-gray-300">Dùng mũi tên để di chuyển.</p>
            <div class="text-sm text-white quiz-font mb-6">
                <p>1. Ăn 💎 sẽ hiện câu hỏi.</p>
                <p>2. Trả lời <span class="text-green-400">ĐÚNG</span>: Nhận kho báu.</p>
                <p>3. Trả lời <span class="text-red-400">SAI</span>: Kho báu bay mất!</p>
            </div>
            
            <!-- Kiểm tra xem user có đăng nhập chưa -->
            <?php if ($current_user_id > 0): ?>
                <button id="start-btn" onclick="Game.init()" class="bg-yellow-600 hover:bg-yellow-500 text-black font-bold py-3 px-6 rounded border-b-4 border-yellow-800 active:border-0 active:mt-1">
                    BẮT ĐẦU
                </button>
            <?php else: ?>
                <div class="text-red-400 text-sm font-bold bg-stone-800 p-2 rounded">
                    Vui lòng đăng nhập để chơi và lưu điểm!
                </div>
            <?php endif; ?>

            <div id="loading-questions" class="hidden mt-4">
                <div class="loader"></div>
                <p class="text-xs text-yellow-200 mt-2">Đang tải câu hỏi từ Server...</p>
            </div>
        </div>

        <!-- POPUP: QUIZ MODAL -->
        <div id="quiz-popup" class="modal absolute z-50 hidden">
            <h1 class="text-lg text-cyan-400 mb-2 tracking-tighter">CÂU HỎI BẢO VỆ</h1>
            <div class="w-full h-1 bg-gray-600 my-2"></div>
            <div class="quiz-font text-white mb-4 text-lg font-bold min-h-[60px] flex items-center justify-center bg-stone-800 rounded p-2 border border-stone-600">
                <span id="quiz-question">Loading...</span>
            </div>
            <div id="quiz-options" class="grid grid-cols-2 gap-3 w-full quiz-font"></div>
            <div id="quiz-feedback" class="mt-3 h-6 text-sm font-bold opacity-0 transition-opacity"></div>
        </div>

        <div id="game-over-screen" class="modal absolute z-50 hidden">
            <h1 class="text-3xl text-red-500 mb-4">THẤT BẠI!</h1>
            <p class="mb-6 text-white quiz-font">Lũ quái vật đã bắt được bạn.</p>
            <p class="mb-6 text-yellow-300 text-sm">Điểm: <span id="final-score">0</span></p>
            <button onclick="Game.restart()" class="bg-red-600 hover:bg-red-500 text-white font-bold py-3 px-6 rounded border-b-4 border-red-800 active:border-0 active:mt-1">
                CHƠI LẠI
            </button>
             <div class="back-home">
            <a href="study.php" class="hover:underline hover:text-yellow-200">⬅ Về nhà</a>
        </div>
        </div>

        <div id="win-screen" class="modal absolute z-50 hidden">
            <h1 class="text-3xl text-green-400 mb-4">CHIẾN THẮNG!</h1>
            <p class="mb-6 text-white quiz-font">Bạn là nhà thông thái vĩ đại!</p>
            <p class="mb-6 text-yellow-300 text-sm">Tổng Điểm: <span id="win-score">0</span></p>
            <button onclick="Game.restart()" class="bg-green-600 hover:bg-green-500 text-white font-bold py-3 px-6 rounded border-b-4 border-green-800 active:border-0 active:mt-1">
                CHƠI LẠI TỪ ĐẦU
            </button>
             <div class="back-home">
            <a href="study.php" class="hover:underline hover:text-yellow-200">⬅ Về nhà</a>
        </div>
        </div>
        
        <div id="level-complete-msg" class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 text-green-400 text-2xl font-bold hidden pointer-events-none drop-shadow-md z-40" style="text-shadow: 2px 2px 0 #000;">
            QUA MÀN!
        </div>
    </div>

    <!-- UI: MOBILE CONTROLS -->
    <div class="w-full p-4 bg-stone-800 border-t-4 border-stone-700 shrink-0 h-40 md:hidden flex justify-center gap-4 z-20">
        <div class="grid grid-cols-3 gap-2 w-48 h-full">
            <div></div><button class="d-pad-btn bg-stone-600 text-white" ontouchstart="Game.handleInput('ArrowUp')" onmousedown="Game.handleInput('ArrowUp')">▲</button><div></div>
            <button class="d-pad-btn bg-stone-600 text-white" ontouchstart="Game.handleInput('ArrowLeft')" onmousedown="Game.handleInput('ArrowLeft')">◀</button>
            <div class="flex items-center justify-center"><div class="w-4 h-4 rounded-full bg-stone-900 opacity-50"></div></div>
            <button class="d-pad-btn bg-stone-600 text-white" ontouchstart="Game.handleInput('ArrowRight')" onmousedown="Game.handleInput('ArrowRight')">▶</button>
            <div></div><button class="d-pad-btn bg-stone-600 text-white" ontouchstart="Game.handleInput('ArrowDown')" onmousedown="Game.handleInput('ArrowDown')">▼</button><div></div>
        </div>
    </div>

    <script>
        // --- CẤU HÌNH ---
        const CONFIG = {
            // Lấy ID từ PHP Session và đưa vào JavaScript
            USER_ID: <?php echo $current_user_id; ?>, 
            API_SAVE_SCORE: 'save_game_score.php',
            API_GET_QUESTIONS: 'get_game_questions.php',
            GAME_TYPE_ID: 1, // ID CỦA KHO BÁU TRÍ TUỆ
            ROWS: 12,
            COLS: 12
        };

        // ============================================================
        // PHẦN 1: MODULE POPUP & CÂU HỎI (QUIZ MANAGER)
        // ============================================================
        const QuizManager = {
            database: [],
            currentQuestion: null,
            callbackCorrect: null, 
            callbackWrong: null,   

            async loadQuestions() {
                try {
                    const response = await fetch(CONFIG.API_GET_QUESTIONS);
                    const data = await response.json();
                    if (data && data.length > 0) {
                        this.database = data;
                        console.log(`Đã tải ${data.length} câu hỏi.`);
                    } else {
                        throw new Error("Empty data");
                    }
                } catch (e) {
                    console.warn("Lỗi tải câu hỏi, dùng mặc định.", e);
                    this.database = [{ q: "1 + 1 = ?", options: ["1", "2", "3", "4"], correct: 1 }];
                }
            },

            show(onCorrect, onWrong) {
                this.callbackCorrect = onCorrect;
                this.callbackWrong = onWrong;

                const randIndex = Math.floor(Math.random() * this.database.length);
                this.currentQuestion = this.database[randIndex];

                document.getElementById('quiz-question').innerText = this.currentQuestion.q;
                const optionsDiv = document.getElementById('quiz-options');
                optionsDiv.innerHTML = '';
                document.getElementById('quiz-feedback').style.opacity = '0';
                
                this.currentQuestion.options.forEach((opt, idx) => {
                    const btn = document.createElement('button');
                    btn.className = 'option-btn';
                    btn.innerText = opt;
                    btn.onclick = () => this.checkAnswer(idx);
                    optionsDiv.appendChild(btn);
                });

                document.getElementById('quiz-popup').classList.remove('hidden');
            },

            checkAnswer(selectedIndex) {
                const isCorrect = selectedIndex === this.currentQuestion.correct;
                const buttons = document.querySelectorAll('.option-btn');
                buttons.forEach(b => b.disabled = true);
                
                const feedbackEl = document.getElementById('quiz-feedback');

                if (isCorrect) {
                    buttons[selectedIndex].classList.add('bg-green-600', 'border-green-400');
                    feedbackEl.innerText = "CHÍNH XÁC! +100 ĐIỂM";
                    feedbackEl.className = "mt-3 h-6 text-sm font-bold text-green-400 opacity-100 transition-opacity";
                    setTimeout(() => {
                        this.close();
                        if (this.callbackCorrect) this.callbackCorrect();
                    }, 1000);
                } else {
                    buttons[selectedIndex].classList.add('bg-red-600', 'border-red-400');
                    buttons[this.currentQuestion.correct].classList.add('bg-green-600', 'border-green-400');
                    feedbackEl.innerText = "SAI RỒI! KIM CƯƠNG BAY MẤT!";
                    feedbackEl.className = "mt-3 h-6 text-sm font-bold text-red-400 opacity-100 transition-opacity";
                    setTimeout(() => {
                        this.close();
                        if (this.callbackWrong) this.callbackWrong();
                    }, 1500);
                }
            },

            close() {
                document.getElementById('quiz-popup').classList.add('hidden');
            }
        };

        // ============================================================
        // PHẦN 2: MODULE GAME ENGINE (GAME LOGIC)
        // ============================================================
        const Game = {
            grid: [],
            player: { x: 1, y: 1 },
            enemies: [],
            gems: [],
            exit: { x: 0, y: 0 },
            
            state: {
                level: 1,
                score: 0,
                lives: 3,
                isActive: false,
                enemyInterval: null,
                currentGemIndex: -1 
            },

            elements: {
                grid: document.getElementById('grid'),
                score: document.getElementById('score-display'),
                level: document.getElementById('level-display'),
                lives: document.getElementById('lives-display'),
                gems: document.getElementById('gems-display')
            },

            async init() {
                document.getElementById('start-btn').classList.add('hidden');
                document.getElementById('loading-questions').classList.remove('hidden');
                
                await QuizManager.loadQuestions();
                
                document.getElementById('loading-questions').classList.add('hidden');
                document.getElementById('start-btn').classList.remove('hidden');
                document.getElementById('start-screen').classList.add('hidden');

                this.resetState();
                this.initGridCSS();
                this.loadLevel();
                
                document.addEventListener('keydown', (e) => this.handleInput(e.key));
                window.addEventListener('resize', () => this.initGridCSS());
            },

            resetState() {
                this.state.level = 1;
                this.state.score = 0;
                this.state.lives = 3;
                this.state.isActive = true;
                this.updateUI();
            },
            
            restart() {
                document.getElementById('game-over-screen').classList.add('hidden');
                document.getElementById('win-screen').classList.add('hidden');
                this.init();
            },

            generateMap() {
                this.grid = [];
                this.gems = [];
                this.enemies = [];
                
                for(let y=0; y<CONFIG.ROWS; y++) {
                    let row = [];
                    for(let x=0; x<CONFIG.COLS; x++) row.push(1);
                    this.grid.push(row);
                }
                
                let cx = 1, cy = 1;
                const maxSteps = (CONFIG.ROWS * CONFIG.COLS) * 3;
                for (let i = 0; i < maxSteps; i++) {
                    this.grid[cy][cx] = 0;
                    const dir = Math.floor(Math.random() * 4);
                    if (dir === 0 && cy > 1) cy--;
                    else if (dir === 1 && cy < CONFIG.ROWS - 2) cy++;
                    else if (dir === 2 && cx > 1) cx--;
                    else if (dir === 3 && cx < CONFIG.COLS - 2) cx++;
                }

                this.player = this.findFreeSpot(1, 1);
                this.exit = this.findFreeSpot(CONFIG.COLS-2, CONFIG.ROWS-2);
                
                const gemCount = 3 + Math.floor(this.state.level * 1.5);
                for(let i=0; i<gemCount; i++) this.gems.push(this.findFreeSpot());
                
                const enemyCount = 1 + Math.floor(this.state.level / 2);
                for(let i=0; i<enemyCount; i++) {
                    let pos = this.findFreeSpot(CONFIG.COLS/2, CONFIG.ROWS/2); 
                    this.enemies.push({ x: pos.x, y: pos.y, id: i });
                }
            },

            findFreeSpot(px = null, py = null) {
                if (px && py && this.grid[py][px] === 0) return {x: px, y: py};
                let s;
                do {
                    s = { x: Math.floor(Math.random()*(CONFIG.COLS-2))+1, y: Math.floor(Math.random()*(CONFIG.ROWS-2))+1 };
                } while (this.grid[s.y][s.x]!==0 || (s.x===this.player.x && s.y===this.player.y) || (s.x===this.exit.x && s.y===this.exit.y) || this.gems.some(g=>g.x===s.x && g.y===s.y) || this.enemies.some(e=>e.x===s.x && e.y===s.y));
                return s;
            },

            loadLevel() {
                clearInterval(this.state.enemyInterval);
                this.generateMap();
                this.render();
                this.updateUI();
                
                let speed = Math.max(300, 1000 - (this.state.level * 50)); 
                this.state.enemyInterval = setInterval(() => this.moveEnemies(), speed);
                this.state.isActive = true;
            },

            handleInput(key) {
                if (!this.state.isActive) return;
                let dx=0, dy=0;
                if (key==='ArrowUp') dy=-1; if (key==='ArrowDown') dy=1;
                if (key==='ArrowLeft') dx=-1; if (key==='ArrowRight') dx=1;
                if (dx===0 && dy===0) return;
                
                let nx = this.player.x+dx, ny = this.player.y+dy;
                if (this.grid[ny][nx] !== 1) { 
                    this.player.x=nx; this.player.y=ny;
                    this.checkInteractions();
                    this.render();
                }
            },

            moveEnemies() {
                if (!this.state.isActive) return;
                this.enemies.forEach(e => {
                    let dx=0, dy=0;
                    if (this.player.x > e.x) dx=1; else if (this.player.x < e.x) dx=-1;
                    if (this.player.y > e.y) dy=1; else if (this.player.y < e.y) dy=-1;
                    
                    let mx = false;
                    if (Math.abs(this.player.x-e.x) > Math.abs(this.player.y-e.y)) mx=true;
                    else if (Math.abs(this.player.x-e.x) === Math.abs(this.player.y-e.y)) mx = Math.random()>0.5;
                    
                    let nx=e.x, ny=e.y;
                    if(mx) nx+=dx; else ny+=dy;
                    
                    if(this.grid[ny][nx]===1 || this.enemies.some(en=>en.id!==e.id && en.x===nx && en.y===ny)) {
                        nx=e.x; ny=e.y;
                        if(mx) ny+=dy; else nx+=dx;
                    }
                    if(this.grid[ny][nx]!==1 && !this.enemies.some(en=>en.id!==e.id && en.x===nx && en.y===ny)) { 
                        e.x=nx; e.y=ny; 
                    }
                });
                this.checkInteractions();
                this.render();
            },

            checkInteractions() {
                const gIdx = this.gems.findIndex(g => g.x === this.player.x && g.y === this.player.y);
                if (gIdx !== -1) {
                    this.state.currentGemIndex = gIdx;
                    this.pauseGame();
                    
                    QuizManager.show(
                        () => this.onGemCollected(), 
                        () => this.onGemMissed()     
                    );
                    return; 
                }

                if (this.player.x===this.exit.x && this.player.y===this.exit.y && this.gems.length===0) {
                    this.nextLevel();
                }

                if (this.enemies.some(e=>e.x===this.player.x && e.y===this.player.y)) {
                    this.handleDeath();
                }
                
                this.updateUI();
            },

            onGemCollected() {
                this.gems.splice(this.state.currentGemIndex, 1);
                this.state.score += 100;
                this.resumeGame();
            },

            onGemMissed() {
                const newPos = this.findFreeSpot();
                this.gems[this.state.currentGemIndex] = newPos;
                this.resumeGame();
            },

            pauseGame() {
                this.state.isActive = false;
                clearInterval(this.state.enemyInterval);
            },
            
            resumeGame() {
                this.state.isActive = true;
                this.render();
                this.updateUI();
                let speed = Math.max(300, 1000 - (this.state.level * 50)); 
                this.state.enemyInterval = setInterval(() => this.moveEnemies(), speed);
            },

            handleDeath() {
                this.state.lives--;
                document.body.classList.add('shake-screen');
                setTimeout(()=>document.body.classList.remove('shake-screen'),500);
                
                if(this.state.lives<=0) {
                    this.pauseGame();
                    document.getElementById('final-score').innerText = this.state.score;
                    document.getElementById('game-over-screen').classList.remove('hidden');
                    this.saveScore();
                } else {
                    this.player = this.findFreeSpot(1,1);
                    this.render();
                }
                this.updateUI();
            },

            nextLevel() {
                this.state.score += 500;
                this.state.level++;
                if(this.state.level > 10) {
                    this.pauseGame();
                    document.getElementById('win-score').innerText = this.state.score;
                    document.getElementById('win-screen').classList.remove('hidden');
                    this.saveScore();
                } else {
                    this.pauseGame();
                    document.getElementById('level-complete-msg').classList.remove('hidden');
                    setTimeout(()=>{
                        document.getElementById('level-complete-msg').classList.add('hidden');
                        this.loadLevel();
                    },1500);
                }
            },

            saveScore() {
                // Kiểm tra User ID trước khi lưu
                if (CONFIG.USER_ID <= 0) {
                    alert("Bạn chưa đăng nhập nên không thể lưu điểm!");
                    return;
                }

                const notif = document.getElementById('save-notification');
                notif.innerText = "Đang lưu điểm..."; notif.classList.add('show'); notif.style.borderLeftColor="#facc15";
                
                fetch(CONFIG.API_SAVE_SCORE, {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ 
                        user_id: CONFIG.USER_ID, 
                        score: this.state.score, 
                        level: this.state.level,
                        game_type_id: CONFIG.GAME_TYPE_ID 
                    })
                }).then(r=>r.json()).then(d=>{
                    if(d.status === 'success') {
                        notif.innerText="Đã lưu điểm!"; notif.style.borderLeftColor="#4ade80";
                    } else {
                        notif.innerText="Lỗi lưu: " + d.message; notif.style.borderLeftColor="#ef4444";
                    }
                    setTimeout(()=>notif.classList.remove('show'),3000);
                }).catch(e=>{
                    notif.innerText="Lỗi kết nối!"; notif.style.borderLeftColor="#ef4444";
                    setTimeout(()=>notif.classList.remove('show'),3000);
                });
            },

            render() {
                this.elements.grid.innerHTML = '';
                for(let y=0; y<CONFIG.ROWS; y++) {
                    for(let x=0; x<CONFIG.COLS; x++) {
                        const c = document.createElement('div');
                        c.classList.add('cell');
                        if (this.grid[y][x] === 1) c.classList.add('wall');
                        else c.classList.add('floor');
                        
                        if (x===this.exit.x && y===this.exit.y) {
                            c.classList.add('exit'); c.innerText = '🚪';
                            if (this.gems.length===0) c.classList.add('open');
                        }
                        if (this.gems.some(g=>g.x===x && g.y===y)) { c.innerText = '💎'; c.classList.add('gem'); }
                        if (x===this.player.x && y===this.player.y) c.innerHTML = '<span class="player">🤠</span>';
                        if (this.enemies.some(e=>e.x===x && e.y===y)) {
                            if (!c.innerHTML.includes('🤠')) c.innerHTML = '';
                            c.innerHTML += '<span class="enemy">💀</span>';
                        }
                        this.elements.grid.appendChild(c);
                    }
                }
            },

            updateUI() {
                this.elements.score.innerText = this.state.score;
                this.elements.level.innerText = this.state.level;
                this.elements.gems.innerText = this.gems.length;
                this.elements.gems.className = this.gems.length===0?"text-green-400 font-bold animate-pulse":"text-white";
                let h=''; for(let i=0;i<this.state.lives;i++) h+='❤'; this.elements.lives.innerText=h;
            },
            
            initGridCSS() {
                const h = document.getElementById('game-container').clientHeight;
                const w = document.getElementById('game-container').clientWidth;
                const size = Math.min(Math.floor((h - 20) / CONFIG.ROWS), Math.floor((w - 20) / CONFIG.COLS));
                const gridEl = this.elements.grid;
                gridEl.style.gridTemplateColumns = `repeat(${CONFIG.COLS}, ${size}px)`;
                gridEl.style.gridTemplateRows = `repeat(${CONFIG.ROWS}, ${size}px)`;
                gridEl.style.width = `${CONFIG.COLS * size}px`;
                gridEl.style.height = `${CONFIG.ROWS * size}px`;
            }
        };
    </script>
</body>
</html>
<?php include("include/footer.html"); ?>