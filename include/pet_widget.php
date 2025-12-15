<?php

if (isset($_SESSION["user_id"]) && $_SESSION["user_id"] > 0):
    $uid_widget = $_SESSION["user_id"];
?>
<style>
    /* --- PET WIDGET STYLES --- */
    #pet-widget-container {
        position: fixed; bottom: 20px; right: 20px; z-index: 9999;
        display: flex; flex-direction: column; align-items: center;
        cursor: pointer; transition: transform 0.2s;
        display: none; /* Ẩn mặc định, JS sẽ hiện sau */
    }
    #pet-widget-container:hover { transform: scale(1.1); }

    .pet-bubble {
        background: white; padding: 8px 15px; border-radius: 20px;
        border: 2px solid #444; margin-bottom: 8px;
        font-family: sans-serif; font-size: 14px; font-weight: bold; color: #333;
        white-space: nowrap; box-shadow: 3px 3px 8px rgba(0,0,0,0.15);
        display: none; position: relative;
    }
    .pet-bubble::after {
        content: ''; position: absolute; bottom: -8px; left: 50%;
        transform: translateX(-50%); border-width: 8px 8px 0;
        border-style: solid; border-color: #444 transparent transparent transparent;
    }

    .widget-pet-sprite {
        width: 100px; height: 100px;
        background-repeat: no-repeat;
        image-rendering: pixelated;
        animation: widget-bounce 2s infinite alternate;
    }

    
    .wp-id-1 { background-image: url('chicken.png'); background-size: 400% 200%; } 
        .wp-id-2 { background-image: url('dog.png'); background-size: 400% 200%; } 
        .wp-id-3 { background-image: url('cat.png'); background-size: 400% 600%; background-position-y: 0%; } 
        .wp-id-4 { background-image: url('octopus.png'); background-size: 400% 600%; background-position-y: 80%; } 
        .wp-id-5 { background-image: url('pig.png'); background-size: 400% 200%; filter: hue-rotate(45deg); } 
        .wp-id-6 { background-image: url('duck.png'); background-size: 400% 200%; filter: sepia(100%) hue-rotate(330deg); }
    .wp-normal { background-position-x: 33.33%; }
    .wp-hungry { background-position-x: 0%; background-position-y: 100% !important; } 
    .wp-sleep  { background-position-x: 0%; }
    
    .wp-id-3.wp-hungry { background-position-x: 0%; background-position-y: 20% !important; }
    .wp-id-4.wp-hungry { background-position-x: 0%; background-position-y: 100% !important; }

    @keyframes widget-bounce { 0% { transform: translateY(0); } 100% { transform: translateY(-8px); } }
</style>

<div id="pet-widget-container" onclick="window.location.href='game3.php'" title="Vào chăm sóc thú cưng">
    <div id="pet-msg" class="pet-bubble">Đói quá... 🍗</div>
    <div id="widget-pet" class="widget-pet-sprite"></div>
</div>

<script>
(function() {

    const basePath = window.location.pathname.includes('/include/') ? '../' : '';
    const WIDGET_API = basePath + 'pet_api.php'; 
    const USER_ID = <?php echo $uid_widget; ?>;
    
    const widgetContainer = document.getElementById('pet-widget-container');
    const widgetPet = document.getElementById('widget-pet');
    const widgetMsg = document.getElementById('pet-msg');

    async function loadWidgetPet() {
        try {
            const res = await fetch(WIDGET_API, {
                method: 'POST',
                body: JSON.stringify({ user_id: USER_ID, action: 'load' })
            });
            const json = await res.json();

            if (json.status === 'success') {
                const pet = json.data;
                widgetContainer.style.display = 'flex'; // Hiện widget
                updateWidgetVisuals(pet);
            } else {
                widgetContainer.style.display = 'none'; // Ẩn nếu chưa có pet
            }
        } catch (e) { console.log("Widget error", e); }
    }

    function updateWidgetVisuals(pet) {
        widgetPet.className = 'widget-pet-sprite';
        widgetPet.classList.add(`wp-id-${pet.pet_id}`);

        let stateClass = 'wp-normal';
        let msg = "";

        if (pet.hunger < 30) {
            stateClass = 'wp-hungry';
            msg = "Đói quá... 🍗";
        } else if (pet.energy < 20) {
            stateClass = 'wp-sleep';
            msg = "Buồn ngủ... 💤";
        } else if (pet.happiness < 30) {
            stateClass = 'wp-normal';
            msg = "Chán quá... 😢";
        } else {
            const happyMsgs = ["Học bài đi! 📚", "Chào bạn! 👋", "Vui quá! 😄"];
            if (Math.random() < 0.05) msg = happyMsgs[Math.floor(Math.random() * happyMsgs.length)];
        }

        widgetPet.classList.add(stateClass);

        if (msg) {
            widgetMsg.innerText = msg;
            widgetMsg.style.display = 'block';
            setTimeout(() => widgetMsg.style.display = 'none', 5000);
        }
    }

    loadWidgetPet();
    setInterval(loadWidgetPet, 60000);
})();
</script>
<?php endif; ?>