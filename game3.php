<?php
session_start();
$current_user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vườn Thú Cưng</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=VT323&display=swap');
        @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap');
        
        body {
            background-color: #2dd4bf;
            font-family: 'VT323', monospace;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            overflow: hidden;
        }

        /* --- MÁY TAMAGOTCHI (SIZE LỚN) --- */
        .device {
            width: 400px;  /* Tăng chiều rộng */
            height: 520px; /* Tăng chiều cao */
            background: #ff5e78;
            border-radius: 50% 50% 45% 45%;
            border: 10px solid #d41c4e; /* Viền dày hơn */
            position: relative;
            box-shadow: 15px 15px 0 rgba(0,0,0,0.15);
            display: flex;
            flex-direction: column;
            align-items: center;
            padding-top: 70px; /* Đẩy màn hình xuống một chút */
            transform: scale(1); /* Giữ nguyên tỉ lệ */
            transition: transform 0.3s;
        }

        /* Responsive: Tự thu nhỏ trên mobile */
        @media (max-height: 600px) {
            .device { transform: scale(0.8); }
        }

        .screen {
            width: 280px;  /* Màn hình rộng hơn */
            height: 260px; /* Màn hình cao hơn */
            background: #ffffff;
            border: 8px solid #444;
            border-radius: 15px;
            position: relative;
            box-shadow: inset 6px 6px 0 rgba(0,0,0,0.1);
            overflow: hidden;
        }

        /* --- MÀN HÌNH CHỌN PET (LOGO ẢNH) --- */
        #selection-screen {
            position: absolute; top: 0; left: 0; width: 100%; height: 100%;
            background: #fffbeb;
            z-index: 60;
            display: flex; flex-direction: column; 
            align-items: center; justify-content: center;
            padding: 10px; text-align: center;
        }
        .sel-title { font-size: 28px; color: #b45309; margin-bottom: 20px; font-weight: bold; }
        
        .sel-grid { 
            display: grid; 
            grid-template-columns: repeat(3, 1fr); 
            gap: 20px; 
            justify-items: center;
        }
        
        .sel-item {
            width: 70px; height: 70px; /* Logo to hơn */
            border: 4px solid #ddd; border-radius: 50%;
            cursor: pointer; background-color: white;
            transition: 0.2s;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }
        
        .sel-item:hover { 
            transform: scale(1.15); 
            border-color: #fcd34d; 
            background-color: #fff7ed;
            box-shadow: 0 0 15px rgba(252, 211, 77, 0.6);
        }

        /* Mapping Logo */
        .sel-pet-1 { background-image: url('hình_ảnh_2025-12-02_010209298-removebg-preview.png'); }
        .sel-pet-2 { background-image: url('hình_ảnh_2025-12-02_010812911-removebg-preview.png'); }
        .sel-pet-3 { background-image: url('hình_ảnh_2025-12-02_010719571-removebg-preview.png'); }
        .sel-pet-4 { background-image: url('hình_ảnh_2025-12-02_005628575-removebg-preview.png'); }
        .sel-pet-5 { background-image: url('hình_ảnh_2025-12-02_010712074-removebg-preview.png'); }
        .sel-pet-6 { background-image: url('hình_ảnh_2025-12-02_010732749-removebg-preview.png'); }


        /* --- GAME SPRITE SYSTEM --- */
        .pet-sprite {
            width: 130px; height: 130px; /* Pet to hơn */
            background-repeat: no-repeat;
            position: absolute;
            bottom: 40px; left: 50%;
            transform: translateX(-50%);
            image-rendering: pixelated; 
            transition: bottom 0.2s;
        }

       
        .pet-id-1 { background-image: url('chicken.png'); background-size: 400% 200%; } 
        
       
        .pet-id-2 { background-image: url('dog.png'); background-size: 400% 200%; } 

        
        .pet-id-3 { background-image: url('cat.png'); background-size: 400% 200%; } 
        .pet-id-3.row-top { background-position-y: 0%; } .pet-id-3.row-bot { background-position-y: 20%; }

      
        .pet-id-4 { background-image: url('octopus.png'); background-size: 400% 200%; filter: hue-rotate(280deg); }

        .pet-id-5 { background-image: url('pig.png'); background-size: 400% 200%; } 
        .pet-id-5.row-top { background-position-y: 80%; } .pet-id-5.row-bot { background-position-y: 100%; }
        .pet-id-6 { background-image: url('duck.png'); background-size: 400% 200%; filter: sepia(100%) hue-rotate(330deg); } 

        /* Mapping X/Y */
        .pose-sleep { background-position-x: 0%; }
        .pose-normal { background-position-x: 33.33%; }
        .pose-play { background-position-x: 66.66%; }
        .pose-goal { background-position-x: 100%; }
        .pose-hungry { background-position-x: 0%; }
        .pose-shower { background-position-x: 33.33%; }
        .pose-sad { background-position-x: 66.66%; }
        .pose-tired { background-position-x: 100%; }

        .pet-id-1.row-top, .pet-id-2.row-top, .pet-id-4.row-top, .pet-id-6.row-top { background-position-y: 0%; }
        .pet-id-1.row-bot, .pet-id-2.row-bot, .pet-id-4.row-bot, .pet-id-6.row-bot { background-position-y: 100%; }

        @keyframes bounce { 0% { bottom: 40px; } 100% { bottom: 45px; } }
        .anim-bounce { animation: bounce 0.8s infinite alternate; }

        .stats-overlay {
            position: absolute; top: 10px; left: 10px; width: 100%;
            font-size: 22px; color: #333; z-index: 30; /* Font to hơn */
            background: rgba(255,255,255,0.8);
            padding: 4px 8px; border-radius: 6px;
        }
        
        .action-btns { 
            margin-top: 40px; 
            display: flex; gap: 20px; 
        }
        
        .btn-circle {
            width: 65px; height: 65px; /* Nút to hơn */
            background: #fcd34d;
            border-radius: 50%; border: 5px solid #b45309;
            box-shadow: 0 5px 0 #b45309; cursor: pointer;
            display: flex; justify-content: center; align-items: center; 
            font-size: 32px; /* Icon to hơn */
        }
        .btn-circle:active { transform: translateY(4px); box-shadow: none; }

        .modal-overlay {
            position: absolute; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.85); z-index: 100;
            display: flex; flex-direction: column; justify-content: center; align-items: center;
            padding: 20px; color: white; font-family: 'Roboto', sans-serif;
        }
        .modal-content {
            background: #fff; color: #333; padding: 20px;
            border-radius: 12px; width: 90%; max-width: 350px;
            text-align: center; border: 5px solid #fcd34d;
            font-size: 18px;
        }
        .quiz-option {
            background: #f3f4f6; border: 1px solid #d1d5db; padding: 12px;
            margin-bottom: 10px; border-radius: 6px; cursor: pointer; font-weight: bold;
        }
        .hidden { display: none !important; }
        
        #msg-box {
            position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);
            background: white; padding: 10px 20px; border: 3px solid black;
            display: none; font-size: 24px; z-index: 50; white-space: nowrap;
            border-radius: 8px; box-shadow: 5px 5px 0 rgba(0,0,0,0.2);
        }
        .score-display {
            position: absolute; top: 20px; right: 20px; background: #000; color: #fbbf24;
            padding: 8px 15px; border-radius: 8px; font-family: 'VT323', monospace; font-size: 30px; z-index: 40;
        }
        
        .pet-id-display {
            position: absolute; top: 10px; right: 10px;
            font-size: 20px; color: #555;
            background: rgba(255,255,255,0.9);
            padding: 2px 8px; border-radius: 6px; z-index: 30; font-weight: bold;
        }
        
        .back-home {
            margin-top: 20px; font-size: 22px; color: white; font-weight: bold; 
            text-shadow: 2px 2px 0 rgba(0,0,0,0.3);
        }
    </style>
</head>
<body>

    <div class="score-display">ĐIỂM: <span id="score-val">0</span></div>

    <!-- Quiz Modal -->
    <div id="quiz-overlay" class="modal-overlay hidden">
        <div class="modal-content">
            <h3 class="text-yellow-600 font-bold mb-4 text-2xl">TRẢ LỜI ĐỂ <span id="quiz-action-name">HÀNH ĐỘNG</span></h3>
            <div id="quiz-question" class="font-bold mb-6 text-xl">Loading...</div>
            <div id="quiz-options"></div>
            <div id="quiz-feedback" class="mt-4 text-lg font-bold"></div>
        </div>
    </div>

    <!-- Game Over Modal -->
    <div id="game-over-overlay" class="modal-overlay hidden" style="z-index: 110;">
        <div class="modal-content" style="border-color: #ef4444;">
            <h3 class="text-red-600 font-bold mb-2 text-2xl">GAME OVER! 💀</h3>
            <p class="mb-4 text-lg">Thú cưng đã kiệt sức!</p>
            <p class="text-xl font-bold mb-6">Điểm: <span id="final-score">0</span></p>
            
            <button onclick="backToSelection()" class="mt-2 bg-blue-500 text-white px-6 py-3 rounded-lg font-bold hover:bg-blue-600 w-full text-lg shadow-md">
                NUÔI CON MỚI
            </button>
            <div id="save-status" class="mt-3 text-sm text-gray-500"></div>
        </div>
    </div>

    <div class="device">
        <div style="position: absolute; top: 20px; color: white; font-size: 32px; font-weight: bold; text-shadow: 3px 3px 0 #d41c4e; font-family: 'VT323';">
            VƯỜN THÚ CƯNG
        </div>

        <div class="screen">
            <!-- Màn hình chọn Pet -->
            <div id="selection-screen" class="hidden">
                <div class="sel-title">CHỌN THÚ CƯNG</div>
                <div class="sel-grid">
                    <div class="sel-item sel-pet-1" onclick="adoptPet(1)" title="Gà Con"></div>
                    <div class="sel-item sel-pet-2" onclick="adoptPet(2)" title="Cún Con"></div>
                    <div class="sel-item sel-pet-3" onclick="adoptPet(3)" title="Mèo Con"></div>
                    <div class="sel-item sel-pet-4" onclick="adoptPet(4)" title="Bạch tuộc"></div>
                    <div class="sel-item sel-pet-5" onclick="adoptPet(5)" title="Heo Con"></div>
                    <div class="sel-item sel-pet-6" onclick="adoptPet(6)" title="Vịt Con"></div>
                </div>
                <div class="mt-8 text-lg text-gray-500 font-bold animate-pulse">Bấm vào để nhận nuôi!</div>
            </div>

            <!-- Màn hình chơi game -->
            <div id="game-ui">
                <div class="stats-overlay">
                    <div>🍗 Đói: <span id="stat-hunger">100</span>%</div>
                    <div>😀 Vui: <span id="stat-happy">100</span>%</div>
                    <div>⚡ Pin: <span id="stat-energy">100</span>%</div>
                </div>
                
                <!-- Pet Sprite -->
                <div id="pet-sprite" class="pet-sprite"></div>
                <!-- Message Box -->
                <div id="msg-box"></div>
                <!-- Pet ID -->
                <div class="pet-id-display">ID: <span id="pet-id-val">1</span></div>
            </div>
        </div>

        <div class="action-btns">
            <button class="btn-circle" onclick="tryInteract('feed')" title="Cho ăn">🍖</button>
            <button class="btn-circle" onclick="tryInteract('play')" title="Chơi đùa">⚽</button>
            <button class="btn-circle" onclick="interact('clean')" title="Tắm">🚿</button>
            <button class="btn-circle" onclick="interact('sleep')" title="Ngủ">🛌</button>
        </div>
        
        <div class="back-home">
            <a href="study.php" class="hover:underline hover:text-yellow-200">⬅ Về nhà</a>
        </div>
    </div>

    <script>
        const USER_ID = <?php echo $current_user_id; ?>;
        const CONFIG = {
            API_PET: 'pet_api.php',
            API_QUESTIONS: 'get_game_questions.php',
            API_SAVE_SCORE: 'save_game_score.php',
            GAME_TYPE_ID: 3
        };
        
        let pet = { pet_id: 1, hunger: 100, happiness: 100, energy: 100, cleanliness: 100 };
        let currentAction = 'idle'; 
        let currentScore = 0; 
        let isGameOver = false;

        const petSprite = document.getElementById('pet-sprite');
        const scoreEl = document.getElementById('score-val');
        const selectionScreen = document.getElementById('selection-screen');
        const gameUI = document.getElementById('game-ui');
        const petIdEl = document.getElementById('pet-id-val');

        async function initGame() {
            if (USER_ID <= 0) return alert("Vui lòng đăng nhập!");
            await QuizManager.init();
            await loadPetData();
            
            // Loop check trạng thái
            setInterval(() => {
                if(!isGameOver && selectionScreen.classList.contains('hidden')) {
                    updateVisuals();
                    checkGameOver();
                }
            }, 500); 
        }

        async function loadPetData() {
            try {
                const res = await fetch(CONFIG.API_PET, {
                    method: 'POST',
                    body: JSON.stringify({ user_id: USER_ID, action: 'load' })
                });
                const json = await res.json();
                
                if (json.status === 'success') {
                    // Đã có pet -> Vào màn hình chơi
                    pet = json.data;
                    showGameScreen();
                    updateUI();
                } else if (json.status === 'no_pet') {
                    // Chưa có pet -> Hiện màn hình chọn
                    showSelectionScreen();
                }
            } catch (e) { console.error(e); }
        }

        function showSelectionScreen() {
            selectionScreen.classList.remove('hidden');
            gameUI.classList.add('hidden');
            document.getElementById('game-over-overlay').classList.add('hidden');
        }

        function showGameScreen() {
            selectionScreen.classList.add('hidden');
            gameUI.classList.remove('hidden');
        }

        function backToSelection() {
            showSelectionScreen();
        }

        // Chọn và tạo pet mới
        async function adoptPet(id) {
            // Hiển thị loading nhẹ
            const loadingText = document.createElement('div');
            loadingText.className = "mt-2 text-blue-500 font-bold text-xl";
            loadingText.innerText = "Đang tạo...";
            selectionScreen.appendChild(loadingText);
            
            try {
                const res = await fetch(CONFIG.API_PET, {
                    method: 'POST',
                    body: JSON.stringify({ user_id: USER_ID, action: 'adopt', pet_id: id })
                });
                const json = await res.json();

                if (json.status === 'success') {
                    pet = json.data;
                    currentScore = 0;
                    isGameOver = false;
                    currentAction = 'idle';
                    scoreEl.innerText = '0';
                    
                    showGameScreen();
                    updateUI();
                    updateVisuals();
                    showMsg("Chào mừng!");
                    
                    loadingText.remove();
                } else {
                    alert(json.message);
                    loadingText.remove();
                }
            } catch (e) { alert("Lỗi kết nối"); loadingText.remove(); }
        }

        function tryInteract(action) {
            if (isGameOver || !selectionScreen.classList.contains('hidden')) return;
            if (action === 'feed' || action === 'play') QuizManager.show(action);
            else interact(action);
        }

        async function interact(action) {
            if (isGameOver) return;

            currentAction = action === 'play' ? 'playing' : 
                            action === 'clean' ? 'bathing' : 
                            action === 'sleep' ? 'sleeping' : 'idle';
            
            // Logic Optimistic UI update...
            if (action === 'feed') {
                pet.hunger = Math.min(100, pet.hunger + 20);
                pet.energy = Math.max(0, pet.energy - 5);
                pet.happiness = Math.max(0, pet.happiness - 5);
            } 
            else if (action === 'play') {
                if (pet.energy >= 20) {
                    pet.happiness = Math.min(100, pet.happiness + 15);
                    pet.hunger = Math.max(0, pet.hunger - 10);
                    pet.energy = Math.max(0, pet.energy - 15);
                } else {
                    showMsg("Mệt quá!");
                    currentAction = 'idle';
                    updateVisuals();
                    return; 
                }
            }
            else if (action === 'clean') {
                pet.cleanliness = 100;
                pet.energy = Math.max(0, pet.energy - 5);
                pet.happiness = Math.max(0, pet.happiness - 5);
            }
            else if (action === 'sleep') {
                pet.energy = 100;
                pet.hunger = Math.max(0, pet.hunger - 10);
                pet.happiness = Math.max(0, pet.happiness - 5);
            }

            currentScore += 5;
            scoreEl.innerText = currentScore;
            updateVisuals();
            updateUI(); 

            try {
                const res = await fetch(CONFIG.API_PET, {
                    method: 'POST',
                    body: JSON.stringify({ user_id: USER_ID, action: action })
                });
                const json = await res.json();
                
                if (json.status === 'success') {
                    pet = json.data;
                    showMsg(json.message);
                    setTimeout(() => {
                        currentAction = 'idle';
                        updateVisuals();
                    }, 3000);
                }
            } catch (e) { currentAction = 'idle'; }
        }

        function checkGameOver() {
            let zeroStats = 0;
            if (pet.hunger <= 0) zeroStats++;
            if (pet.happiness <= 0) zeroStats++;
            if (pet.energy <= 0) zeroStats++;

            if (zeroStats >= 2) triggerGameOver();
        }

        function triggerGameOver() {
            if(isGameOver) return;
            isGameOver = true;
            
            petSprite.style.filter = "grayscale(100%)";
            document.getElementById('final-score').innerText = currentScore;
            document.getElementById('game-over-overlay').classList.remove('hidden');
            
            fetch(CONFIG.API_SAVE_SCORE, {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ user_id: USER_ID, score: currentScore, level: 1, game_type_id: CONFIG.GAME_TYPE_ID })
            });
        }

        function updateVisuals() {
            // Reset filter
            petSprite.style.filter = "none";
            petSprite.className = `pet-sprite pet-id-${pet.pet_id}`; 

            let rowClass = 'row-top';
            let poseClass = 'pose-normal';
            let animClass = 'anim-bounce';

            if (currentAction === 'playing') { poseClass = 'pose-play'; }
            else if (currentAction === 'sleeping') { poseClass = 'pose-sleep'; }
            else if (currentAction === 'bathing') { 
                poseClass = 'pose-shower'; rowClass = 'row-bot'; 
            }
            else {
                const h = pet.hunger;
                const ha = pet.happiness;
                const e = pet.energy;
                const threshold = 30; 
                if (h < threshold || ha < threshold || e < threshold) {
                    const minVal = Math.min(h, ha, e);
                    rowClass = 'row-bot'; 
                    if (minVal === h) poseClass = 'pose-hungry'; 
                    else if (minVal === ha) poseClass = 'pose-sad'; 
                    else poseClass = 'pose-tired';
                }
            }
            petSprite.classList.add(rowClass, poseClass, animClass);
        }

        function updateUI() {
            document.getElementById('stat-hunger').innerText = pet.hunger;
            document.getElementById('stat-happy').innerText = pet.happiness;
            document.getElementById('stat-energy').innerText = pet.energy;
            if(pet.pet_id) petIdEl.innerText = pet.pet_id;
        }

        function showMsg(text) {
            const box = document.getElementById('msg-box');
            box.innerText = text;
            box.style.display = 'block';
            setTimeout(() => box.style.display = 'none', 1500);
        }

        const QuizManager = {
            data: [],
            pendingAction: null,
            async init() {
                try {
                    const res = await fetch(CONFIG.API_QUESTIONS);
                    const json = await res.json();
                    if(json && json.length > 0) this.data = json;
                    else this.data = [{q: "1+1=?", options:["1","2","3","4"], correct:1}];
                } catch(e) { this.data = [{q: "1+1=?", options:["1","2","3","4"], correct:1}]; }
            },
            show(action) {
                this.pendingAction = action;
                document.getElementById('quiz-action-name').innerText = action === 'feed' ? 'CHO ĂN' : 'CHƠI ĐÙA';
                const q = this.data[Math.floor(Math.random() * this.data.length)];
                document.getElementById('quiz-question').innerText = q.q;
                const optDiv = document.getElementById('quiz-options');
                optDiv.innerHTML = '';
                document.getElementById('quiz-feedback').innerText = '';
                q.options.forEach((opt, idx) => {
                    const btn = document.createElement('div');
                    btn.className = 'quiz-option'; btn.innerText = opt;
                    btn.onclick = () => this.check(idx, q.correct);
                    optDiv.appendChild(btn);
                });
                document.getElementById('quiz-overlay').classList.remove('hidden');
            },
            check(selected, correct) {
                const feedback = document.getElementById('quiz-feedback');
                if (selected === correct) {
                    feedback.innerText = "CHÍNH XÁC! ✅"; feedback.style.color = "green";
                    setTimeout(() => { this.close(); interact(this.pendingAction); }, 800);
                } else {
                    feedback.innerText = "SAI RỒI! ❌"; feedback.style.color = "red";
                    setTimeout(() => { this.close(); showMsg("Thất bại!"); }, 1000);
                }
            },
            close() { document.getElementById('quiz-overlay').classList.add('hidden'); }
        };

        initGame();
    </script>
</body>
</html>
 