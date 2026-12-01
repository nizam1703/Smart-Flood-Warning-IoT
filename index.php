<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Flood Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/hammerjs@2.0.8"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-zoom@2.0.1/dist/chartjs-plugin-zoom.min.js"></script>
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'theme-bg': '#0A1931',
                        'theme-card': '#1A3D63',
                        'theme-accent': '#4A7FA7',
                        'theme-light': '#B3CFE5',
                        'theme-white': '#F6FAFD',
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-theme-bg text-theme-white font-sans p-4 md:p-8 min-h-screen">
    <div class="max-w-7xl mx-auto">
        
        <div class="flex justify-between items-center mb-8 border-b border-theme-accent pb-4">
            <div>
                <h1 class="text-3xl md:text-4xl font-bold text-theme-white">🌊 Smart Flood Warning</h1>
                <p class="text-theme-light mt-2">Pemantauan Sensor Real-time & Analitik AI</p>
            </div>
            <div class="text-right">
                <div class="inline-flex items-center space-x-2 bg-theme-card px-4 py-2 rounded-full border border-theme-accent">
                    <div
                        id="connection-dot"
                        class="w-3 h-3 bg-yellow-400 rounded-full animate-pulse">
                    </div>

                    <span
                        id="connection-label"
                        class="text-sm text-theme-light font-semibold">
                        Menghubungkan
                    </span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-theme-card p-6 rounded-xl shadow-lg border-l-4 border-theme-accent">
                <p class="text-theme-light text-sm uppercase font-bold tracking-wider">Jarak Sensor ke Permukaan Air</p>
                <h2 class="text-4xl font-bold mt-2" id="val-distance">-- cm</h2>
                <p class="text-theme-light text-xs mt-2">Tinggi air: <span id="val-height">-- cm</span></p>
            </div>
            <div class="bg-theme-card p-6 rounded-xl shadow-lg border-l-4 border-theme-accent">
                <p class="text-theme-light text-sm uppercase font-bold tracking-wider">Water Level</p>
                <h2 class="text-3xl font-bold mt-2" id="val-water">--</h2>
            </div>
            <div class="bg-theme-card p-6 rounded-xl shadow-lg border-l-4 border-theme-accent">
                <p class="text-theme-light text-sm uppercase font-bold tracking-wider">Kondisi Hujan</p>
                <h2 class="text-3xl font-bold mt-1" id="val-rain">--</h2>
                <!-- Tambahan teks durasi hujan di sini -->
                <p class="text-theme-light text-sm mt-1 font-semibold" id="val-rain-duration"></p>
            </div>
            <div class="bg-theme-card p-6 rounded-xl shadow-lg flex flex-col justify-center items-center text-center transition-colors duration-500" id="card-status">
                <p class="text-theme-white text-sm uppercase font-bold tracking-wider opacity-80">Status Saat Ini</p>
                <h2 class="text-3xl font-black mt-2 tracking-widest" id="val-status">MEMUAT...</h2>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2 bg-theme-card p-6 rounded-xl shadow-lg border border-theme-accent">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-bold text-theme-light">Pergerakan Jarak Air (10 Data Terakhir)</h3>
                    <button
                        onclick="if (sensorChart.resetZoom) sensorChart.resetZoom()"
                        class="text-xs bg-theme-accent text-theme-white px-3 py-1 rounded hover:bg-theme-light hover:text-theme-bg transition">
                        Reset Zoom
                    </button>
                </div>
                <div class="relative h-72 w-full">
                    <canvas id="sensorChart"></canvas>
                </div>
            </div>

            <div class="bg-theme-card p-6 rounded-xl shadow-lg border border-theme-accent flex flex-col h-full">
                <h3 class="text-lg font-bold text-theme-light mb-4">🚨 Riwayat Insiden</h3>
                <div class="overflow-y-auto flex-1">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs text-theme-light border-b border-theme-accent/50 uppercase">
                            <tr>
                                <th class="pb-2">Waktu</th>
                                <th class="pb-2">Jenis</th>
                                <th class="pb-2">Detail</th>
                            </tr>
                        </thead>
                        <tbody id="history-tbody">
                            <tr><td colspan="3" class="text-center py-4 text-theme-light">Memuat...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- AI assistant panel: asks questions using sensor and rain-event history stored in MySQL. -->
        <section class="mt-8 bg-theme-card rounded-2xl border border-theme-accent shadow-xl overflow-hidden">
            <div class="p-5 md:p-6 border-b border-theme-accent/60 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs uppercase tracking-[.2em] text-theme-light font-bold">AI Monitoring Assistant</p>
                    <h2 class="text-2xl font-bold mt-1">Tanya Sistem Banjir</h2>
                    <p class="text-sm text-theme-light mt-1">Tanyakan kondisi sensor, riwayat hujan, dan durasi kejadian kepada Gemini.</p>
                </div>
                <span class="text-xs rounded-full border border-emerald-400/40 bg-emerald-400/10 text-emerald-200 px-3 py-2">Gemini AI · Data MySQL</span>
            </div>
            <div id="ai-chat-messages" class="p-5 md:p-6 h-80 overflow-y-auto space-y-4" aria-live="polite">
                <div class="max-w-[90%] rounded-2xl rounded-tl-sm bg-theme-bg/80 border border-theme-accent/50 p-4">
                    <p class="text-xs text-theme-light mb-1 font-semibold">Flood AI Assistant</p>
                    <p class="text-sm">Halo! Saya bisa membantu membaca data pemantauan. Coba tanyakan, “Kapan terakhir hujan dan berapa lama?” atau “Bagaimana kondisi air sekarang?”</p>
                </div>
            </div>
            <div class="px-5 md:px-6 pb-4 flex flex-wrap gap-2">
                <button type="button" class="ai-suggestion text-xs border border-theme-accent rounded-full px-3 py-2 hover:bg-theme-accent" data-question="Bagaimana kondisi air sekarang?">Status air sekarang</button>
                <button type="button" class="ai-suggestion text-xs border border-theme-accent rounded-full px-3 py-2 hover:bg-theme-accent" data-question="Kapan terakhir hujan dan berapa lama durasinya?">Terakhir hujan</button>
                <button type="button" class="ai-suggestion text-xs border border-theme-accent rounded-full px-3 py-2 hover:bg-theme-accent" data-question="Tampilkan riwayat hujan yang tercatat.">Riwayat hujan</button>
                <button type="button" class="ai-suggestion text-xs border border-theme-accent rounded-full px-3 py-2 hover:bg-theme-accent" data-question="Apakah ketinggian air mengalami kenaikan?">Tren ketinggian air</button>
            </div>
            
            <form id="ai-chat-form" class="p-4 md:p-5 border-t border-theme-accent/60 flex gap-2 items-center">
                <!-- Tombol STT -->
                <button
                    type="button"
                    id="ai-mic-btn"
                    title="Berbicara dengan AI"
                    class="shrink-0 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white px-4 py-3 text-lg">
                    🎤
                </button>

                <input
                    id="ai-chat-input"
                    type="text"
                    maxlength="2000"
                    autocomplete="off"
                    placeholder="Ketik atau bicara kepada AI..."
                    class="min-w-0 flex-1 rounded-xl bg-theme-bg border border-theme-accent px-4 py-3 text-sm text-white placeholder:text-theme-light/60 focus:outline-none focus:ring-2 focus:ring-sky-400">

                <button
                    id="ai-chat-send"
                    type="submit"
                    class="shrink-0 rounded-xl bg-sky-500 hover:bg-sky-400 text-white font-bold px-5 py-3 text-sm disabled:opacity-50">
                    Kirim
                </button>
            </form>

            <p id="voice-status" class="px-5 md:px-6 pb-2 text-xs text-theme-light/70">
                🎤 Tekan mikrofon untuk berbicara dengan AI.
            </p>

            <p class="px-5 md:px-6 pb-4 text-[11px] text-theme-light/70">Jawaban AI didasarkan pada data yang tersimpan. Jika riwayat hujan belum tercatat, AI akan menyampaikan bahwa data belum tersedia.</p>
        </section>

    </div>

    <script>
        const ctx = document.getElementById('sensorChart').getContext('2d');
        const sensorChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: [],
                datasets: [
                    {
                        label: 'Jarak Air (cm)',
                        borderColor: '#F6FAFD', 
                        backgroundColor: 'rgba(246, 250, 253, 0.1)',
                        borderWidth: 3,
                        data: [],
                        tension: 0.3,
                        yAxisID: 'y'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                color: '#B3CFE5',
                scales: {
                    x: { ticks: { color: '#B3CFE5' }, grid: { color: 'rgba(74, 127, 167, 0.2)' } },
                    y: { 
                        type: 'linear', display: true, position: 'left', 
                        title: { display: true, text: 'Jarak (cm)', color: '#F6FAFD' },
                        ticks: { color: '#F6FAFD' }, grid: { color: 'rgba(74, 127, 167, 0.2)' },
                        min: 1,  // DIUBAH: Batas bawah jarak menjadi 1 cm
                        max: 20  // DIUBAH: Batas atas jarak menjadi 20 cm
                    }
                },
                plugins: {
                    legend: { labels: { color: '#F6FAFD' } },
                    zoom: {
                        zoom: { wheel: { enabled: true }, pinch: { enabled: true }, mode: 'x' },
                        pan: { enabled: true, mode: 'x' }
                    }
                }
            }
        });

        
        async function fetchDashboardData() {

            const connectionDot =
                document.getElementById('connection-dot');

            const connectionLabel =
                document.getElementById('connection-label');

            try {

                const response = await fetch('api_data.php', {
                    cache: 'no-store'
                });

                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }

                const data = await response.json();

                connectionDot.className =
                    'w-3 h-3 bg-green-400 rounded-full animate-pulse';

                connectionLabel.textContent = 'Live';

                if (data.latest) {

                    document.getElementById('val-distance')
                        .textContent =
                        data.latest.distance_cm + ' cm';

                    document.getElementById('val-height')
                        .textContent =
                        data.latest.water_height_cm + ' cm';

                    document.getElementById('val-water')
                        .textContent =
                        data.latest.water_cat;

                    document.getElementById('val-rain')
                        .textContent =
                        data.latest.rain_cat;

                    document.getElementById('val-rain-duration')
                        .textContent =
                        data.latest.rain_duration_text;

                    const statusEl =
                        document.getElementById('val-status');

                    const statusCard =
                        document.getElementById('card-status');

                    statusEl.textContent =
                        data.latest.status_text;

                    statusCard.style.backgroundColor =
                        data.latest.status_color;

                } else {

                    document.getElementById('val-distance')
                        .textContent = '-- cm';

                    document.getElementById('val-height')
                        .textContent = '-- cm';

                    document.getElementById('val-water')
                        .textContent = '--';

                    document.getElementById('val-rain')
                        .textContent = '--';

                    document.getElementById('val-rain-duration')
                        .textContent = '';

                    document.getElementById('val-status')
                        .textContent = 'BELUM ADA DATA';

                }

                // UPDATE GRAFIK
                const chartData = data.chart || {};

                let labelsArray = Array.isArray(chartData.labels) ? chartData.labels : [];
                let distanceArray = Array.isArray(chartData.distance) ? chartData.distance : [];

                // DIUBAH: Mengambil hanya 10 data terakhir menggunakan slice(-10)
                sensorChart.data.labels = labelsArray.slice(-10);
                sensorChart.data.datasets[0].data = distanceArray.slice(-10);

                sensorChart.update('none');

                // UPDATE RIWAYAT INSIDEN
                const tbody =
                    document.getElementById('history-tbody');

                tbody.replaceChildren();

                const history = Array.isArray(data.history)
                    ? data.history
                    : [];

                if (history.length > 0) {

                    history.forEach(item => {

                        const tr = document.createElement('tr');

                        tr.className =
                            'border-b border-theme-accent/30';

                        const timeCell =
                            document.createElement('td');

                        timeCell.className =
                            'py-3 text-theme-white';

                        timeCell.textContent =
                            item.time_formatted || '-';

                        const typeCell =
                            document.createElement('td');

                        typeCell.className =
                            'py-3 font-bold text-[#F6FAFD]';

                        typeCell.textContent =
                            item.event_type || '-';

                        const descriptionCell =
                            document.createElement('td');

                        descriptionCell.className =
                            'py-3 text-xs text-theme-light';

                        descriptionCell.textContent =
                            item.description || '-';

                        tr.appendChild(timeCell);

                        tr.appendChild(typeCell);

                        tr.appendChild(descriptionCell);

                        tbody.appendChild(tr);

                    });

                } else {

                    const tr = document.createElement('tr');

                    const td = document.createElement('td');

                    td.colSpan = 3;

                    td.className =
                        'text-center py-4 text-theme-light';

                    td.textContent = 'Belum ada insiden.';

                    tr.appendChild(td);

                    tbody.appendChild(tr);

                }

            } catch (error) {

                console.error(
                    'Gagal mengambil data dashboard:',
                    error
                );

                connectionDot.className =
                    'w-3 h-3 bg-red-500 rounded-full';

                connectionLabel.textContent = 'Offline';

                document.getElementById('val-status')
                    .textContent = 'OFFLINE';

                document.getElementById('card-status')
                    .style.backgroundColor = '#6b7280';

            }

        }


        // Website-to-n8n chat uses a same-origin PHP proxy; no public webhook or Cloudflare.
        const chatForm = document.getElementById('ai-chat-form');
        const chatInput = document.getElementById('ai-chat-input');
        const chatSend = document.getElementById('ai-chat-send');
        const chatMessages = document.getElementById('ai-chat-messages');
        const chatSessionId = (() => {
            let id = sessionStorage.getItem('flood_ai_session');
            if (!id) { id = 'dash-' + Math.random().toString(36).slice(2) + Date.now().toString(36); sessionStorage.setItem('flood_ai_session', id); }
            return id;
        })();

        function addChatBubble(text, who = 'ai') {
            const wrap = document.createElement('div');

            wrap.className = who === 'user'
                ? 'ml-auto max-w-[90%] rounded-2xl rounded-tr-sm bg-sky-600 p-4'
                : 'max-w-[90%] rounded-2xl rounded-tl-sm bg-theme-bg/80 border border-theme-accent/50 p-4';

            const label = document.createElement('p');
            label.className = 'text-xs text-theme-light mb-1 font-semibold';
            label.textContent = who === 'user' ? 'Anda' : 'Flood AI Assistant';

            const body = document.createElement('p');
            body.className = 'text-sm whitespace-pre-wrap';
            body.textContent = text;

            wrap.append(label, body);

            // Tombol TTS hanya ditampilkan pada pesan AI
            if (who === 'ai') {
                const speakBtn = document.createElement('button');
                speakBtn.addEventListener('click', () => {
                    speakText(body.textContent);
                });

                wrap.appendChild(speakBtn);
            }

            chatMessages.appendChild(wrap);
            chatMessages.scrollTop = chatMessages.scrollHeight;

            return body;
        }

        function speakText(text) {
            if (!('speechSynthesis' in window)) {
                alert('Browser tidak mendukung fitur Text-to-Speech.');
                return;
            }

            // Hentikan suara sebelumnya
            window.speechSynthesis.cancel();

            const utterance = new SpeechSynthesisUtterance(text);

            utterance.lang = 'id-ID';
            utterance.rate = 1;
            utterance.pitch = 1;
            utterance.volume = 1;

            // Prioritaskan suara bahasa Indonesia
            const voices = window.speechSynthesis.getVoices();

            const indoVoice = voices.find(voice =>
                voice.lang.toLowerCase() === 'id-id'
            );

            if (indoVoice) {
                utterance.voice = indoVoice;
            }

            window.speechSynthesis.speak(utterance);
        }

        const micBtn = document.getElementById('ai-mic-btn');
        const voiceStatus = document.getElementById('voice-status');

        const SpeechRecognition =
            window.SpeechRecognition ||
            window.webkitSpeechRecognition;

        let recognition = null;
        let isListening = false;

        if (SpeechRecognition) {

            recognition = new SpeechRecognition();

            recognition.lang = 'id-ID';
            recognition.continuous = false;
            recognition.interimResults = false;
            recognition.maxAlternatives = 1;

            micBtn.addEventListener('click', () => {

                if (isListening) {
                    recognition.stop();
                    return;
                }

                try {
                    recognition.start();
                } catch (error) {
                    voiceStatus.textContent =
                        'Mikrofon sedang digunakan. Coba beberapa saat lagi.';
                }

            });

            recognition.onstart = () => {

                isListening = true;

                micBtn.textContent = '⏹️';

                micBtn.classList.remove('bg-emerald-600');
                micBtn.classList.add('bg-red-600');

                voiceStatus.textContent =
                    '🎙️ Mendengarkan... Silakan berbicara.';
            };

            recognition.onresult = (event) => {

                const transcript =
                    event.results[0][0].transcript.trim();

                if (transcript) {

                    chatInput.value = transcript;

                    voiceStatus.textContent =
                        'Ucapan dikenali: ' + transcript;

                    // Langsung kirim pertanyaan ke AI
                    sendAIQuestion(transcript);
                }
            };

            recognition.onerror = (event) => {

                voiceStatus.textContent =
                    'Gagal mengenali suara: ' + event.error;

            };

            recognition.onend = () => {

                isListening = false;

                micBtn.textContent = '🎤';

                micBtn.classList.remove('bg-red-600');
                micBtn.classList.add('bg-emerald-600');

            };

        } else {

            micBtn.disabled = true;
            micBtn.textContent = '🚫';

            voiceStatus.textContent =
                'Browser tidak mendukung Speech-to-Text. Gunakan Chrome atau Edge.';
        }

        function speakText(text) {
            if (!('speechSynthesis' in window) || !text) return;

            window.speechSynthesis.cancel();

            const utterance = new SpeechSynthesisUtterance(text);
            utterance.lang = 'id-ID';
            utterance.rate = 1;
            utterance.pitch = 1;
            utterance.volume = 1;

            const voices = window.speechSynthesis.getVoices();
            const indoVoice = voices.find(v =>
                v.lang.toLowerCase() === 'id-id'
            );

            if (indoVoice) utterance.voice = indoVoice;

            window.speechSynthesis.speak(utterance);
        }

        async function sendAIQuestion(question) {
            const q = String(question || '').trim(); if (!q || chatSend.disabled) return;
            addChatBubble(q, 'user'); chatInput.value=''; chatSend.disabled=true; chatSend.textContent='...';
            const pending = addChatBubble('Sedang membaca data pemantauan...', 'ai');
            try {
                const response = await fetch('chat_proxy.php', {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({message:q, sessionId:chatSessionId})});
                const data = await response.json();
                if (!response.ok) throw new Error(data.error || 'Permintaan AI gagal.');
                const aiReply = data.reply || data.output || 'AI tidak mengembalikan jawaban.';
                pending.textContent = aiReply;
                speakText(aiReply);
            } catch (err) { pending.textContent = 'Maaf, belum dapat menghubungi AI. ' + err.message; }
            finally { chatSend.disabled=false; chatSend.textContent='Kirim'; chatInput.focus(); chatMessages.scrollTop=chatMessages.scrollHeight; }
        }
        chatForm.addEventListener('submit', e => { e.preventDefault(); sendAIQuestion(chatInput.value); });
        document.querySelectorAll('.ai-suggestion').forEach(btn => btn.addEventListener('click', () => sendAIQuestion(btn.dataset.question)));

        fetchDashboardData();
        setInterval(fetchDashboardData, 3000);
    </script>
</body>
</html>