/**
 * AksaraScan — Modul Halaman Kuis Interaktif
 * Menjalankan kuis pilihan ganda tanpa database menggunakan citra asli
 * 20 induk huruf Aksara Lampung dari dataset Lampung.
 */
(function () {
    'use strict';

    const characters = Array.isArray(window.AKSARA_CHARACTERS) ? window.AKSARA_CHARACTERS : [];

    const startScreen = document.getElementById('quizStartScreen');
    const playScreen = document.getElementById('quizPlayScreen');
    const resultScreen = document.getElementById('quizResultScreen');

    const btnStartQuiz = document.getElementById('btnStartQuiz');
    const btnNextQuestion = document.getElementById('btnNextQuestion');
    const btnRetryQuiz = document.getElementById('btnRetryQuiz');

    const progressText = document.getElementById('quizProgressText');
    const liveScoreEl = document.getElementById('quizLiveScore');
    const progressBar = document.getElementById('quizProgressBar');
    const charImageEl = document.getElementById('quizCharacterImage');
    const categoryBadge = document.getElementById('quizCategoryBadge');
    const questionText = document.getElementById('quizQuestionText');
    const questionHint = document.getElementById('quizQuestionHint');
    const optionsContainer = document.getElementById('quizOptionsContainer');

    const feedbackBox = document.getElementById('quizFeedbackBox');
    const feedbackTitle = document.getElementById('quizFeedbackTitle');
    const feedbackDesc = document.getElementById('quizFeedbackDesc');

    let questions = [];
    let currentIndex = 0;
    let correctCount = 0;
    let reviewEntries = [];
    let hasAnsweredCurrent = false;

    function shuffleArray(arr) {
        const copy = arr.slice();
        for (let i = copy.length - 1; i > 0; i -= 1) {
            const j = Math.floor(Math.random() * (i + 1));
            [copy[i], copy[j]] = [copy[j], copy[i]];
        }
        return copy;
    }

    function buildQuestions(totalRequested) {
        const pool = shuffleArray(characters);
        const count = Math.min(totalRequested, pool.length);
        const selected = pool.slice(0, count);

        return selected.map((target, idx) => {
            const distractors = shuffleArray(characters.filter((c) => c.id !== target.id)).slice(0, 3);
            const useReadingMode = idx % 2 === 1;
            const imageUrl = `/${target.image_path}`;

            if (!useReadingMode) {
                const rawOptions = shuffleArray([target, ...distractors]).map((c) => ({
                    label: `Huruf "${c.name}" (${c.code})`,
                    isCorrect: c.id === target.id
                }));

                return {
                    category: 'Kenali Bentuk Aksara',
                    imageUrl,
                    prompt: 'Perhatikan gambar Aksara Lampung di samping. Induk huruf apakah yang ditampilkan?',
                    hint: `Kelompok fonetik: ${target.group}.`,
                    options: rawOptions,
                    correctLabel: `Huruf "${target.name}" (${target.code})`,
                    explanation: `Gambar tersebut adalah huruf "${target.name}" (${target.code}) dengan pelafalan ${target.reading}.`
                };
            }

            const rawOptions = shuffleArray([target, ...distractors]).map((c) => ({
                label: `${c.reading} — Contoh: ${c.example_word}`,
                isCorrect: c.id === target.id
            }));

            return {
                category: 'Pelafalan & Contoh Kata',
                imageUrl,
                prompt: 'Bagaimanakah cara membaca dan contoh kosakata untuk karakter Aksara Lampung pada gambar ini?',
                hint: `Urutan Kelabai Surat #${target.order} (${target.group}).`,
                options: rawOptions,
                correctLabel: `${target.reading} — Contoh: ${target.example_word}`,
                explanation: `Karakter ini adalah "${target.name}" (${target.reading}), contoh kata: ${target.example_word}.`
            };
        });
    }

    function renderQuestion() {
        const q = questions[currentIndex];
        const total = questions.length;
        hasAnsweredCurrent = false;

        progressText.textContent = `Soal ${currentIndex + 1} dari ${total}`;
        liveScoreEl.textContent = `Benar: ${correctCount}`;
        const pct = Math.round((currentIndex / total) * 100);
        progressBar.style.width = `${pct}%`;
        progressBar.setAttribute('aria-valuenow', String(pct));

        charImageEl.src = q.imageUrl;
        categoryBadge.textContent = q.category;
        questionText.textContent = q.prompt;
        questionHint.textContent = q.hint;

        feedbackBox.classList.add('d-none');
        optionsContainer.innerHTML = '';

        const letters = ['A', 'B', 'C', 'D'];
        q.options.forEach((opt, i) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'as-quiz-option';
            btn.innerHTML = `
                <span><span class="badge bg-light text-dark border me-2">${letters[i]}</span>${opt.label}</span>
                <i class="bi bi-circle text-muted option-status-icon"></i>
            `;
            btn.addEventListener('click', () => handleAnswer(btn, opt, q));
            optionsContainer.appendChild(btn);
        });

        btnNextQuestion.innerHTML = currentIndex === total - 1
            ? 'Lihat Hasil <i class="bi bi-check2-all ms-1"></i>'
            : 'Soal Berikutnya <i class="bi bi-arrow-right ms-1"></i>';
    }

    function handleAnswer(clickedBtn, selectedOpt, questionObj) {
        if (hasAnsweredCurrent) return;
        hasAnsweredCurrent = true;

        const allBtns = optionsContainer.querySelectorAll('.as-quiz-option');
        allBtns.forEach((btn, idx) => {
            btn.disabled = true;
            const icon = btn.querySelector('.option-status-icon');
            const isOptCorrect = questionObj.options[idx].isCorrect;
            if (isOptCorrect) {
                btn.classList.add('is-correct');
                if (icon) icon.className = 'bi bi-check-circle-fill text-success option-status-icon';
            }
        });

        if (selectedOpt.isCorrect) {
            correctCount += 1;
            feedbackBox.className = 'alert alert-success border-0 rounded-3 mb-0';
            feedbackTitle.textContent = 'Jawaban Tepat!';
        } else {
            clickedBtn.classList.add('is-wrong');
            const wrongIcon = clickedBtn.querySelector('.option-status-icon');
            if (wrongIcon) wrongIcon.className = 'bi bi-x-circle-fill text-danger option-status-icon';
            feedbackBox.className = 'alert alert-danger border-0 rounded-3 mb-0';
            feedbackTitle.textContent = 'Kurang Tepat';
        }

        liveScoreEl.textContent = `Benar: ${correctCount}`;
        feedbackDesc.textContent = questionObj.explanation;
        feedbackBox.classList.remove('d-none');

        const donePct = Math.round(((currentIndex + 1) / questions.length) * 100);
        progressBar.style.width = `${donePct}%`;
        progressBar.setAttribute('aria-valuenow', String(donePct));

        reviewEntries.push({
            number: currentIndex + 1,
            prompt: questionObj.prompt,
            userAnswer: selectedOpt.label,
            correctAnswer: questionObj.correctLabel,
            isCorrect: selectedOpt.isCorrect
        });
    }

    function showResults() {
        playScreen.classList.add('d-none');
        resultScreen.classList.remove('d-none');

        const total = questions.length;
        const score = Math.round((correctCount / total) * 100);
        const wrong = total - correctCount;

        document.getElementById('resultScoreValue').textContent = String(score);
        document.getElementById('resultTotalCount').textContent = String(total);
        document.getElementById('resultCorrectCount').textContent = String(correctCount);
        document.getElementById('resultWrongCount').textContent = String(wrong);

        const predicateBadge = document.getElementById('resultPredicateBadge');
        const summaryText = document.getElementById('resultSummaryText');

        if (score >= 80) {
            predicateBadge.textContent = 'Sangat Baik';
            summaryText.textContent = 'Pemahaman Anda terhadap bentuk dan bacaan Kelabai Surat sangat baik. Pertahankan!';
        } else if (score >= 60) {
            predicateBadge.textContent = 'Cukup Baik';
            summaryText.textContent = 'Hasil sudah cukup baik! Tinjau kembali beberapa karakter di halaman Belajar untuk skor sempurna.';
        } else {
            predicateBadge.textContent = 'Perlu Latihan Lagi';
            summaryText.textContent = 'Jangan menyerah — pelajari bentuk 20 huruf di menu Belajar lalu coba kuis kembali.';
        }

        const reviewList = document.getElementById('quizReviewList');
        reviewList.innerHTML = reviewEntries.map((item) => `
            <div class="p-3 rounded-3 border ${item.isCorrect ? 'bg-success-subtle border-success-subtle' : 'bg-danger-subtle border-danger-subtle'} small">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <strong>Soal #${item.number}</strong>
                    <span class="badge ${item.isCorrect ? 'bg-success' : 'bg-danger'}">${item.isCorrect ? 'Benar' : 'Salah'}</span>
                </div>
                <div class="text-dark mb-1">${item.prompt}</div>
                <div class="text-muted">Jawaban Anda: <strong>${item.userAnswer}</strong></div>
                ${!item.isCorrect ? `<div class="text-success">Jawaban Benar: <strong>${item.correctAnswer}</strong></div>` : ''}
            </div>
        `).join('');
    }

    function startQuiz() {
        if (characters.length < 4) return;
        const checkedRadio = document.querySelector('input[name="quizCount"]:checked');
        const requestedCount = checkedRadio ? Number(checkedRadio.value) : 10;

        questions = buildQuestions(requestedCount);
        currentIndex = 0;
        correctCount = 0;
        reviewEntries = [];

        startScreen.classList.add('d-none');
        resultScreen.classList.add('d-none');
        playScreen.classList.remove('d-none');

        renderQuestion();
    }

    if (btnStartQuiz) {
        btnStartQuiz.addEventListener('click', startQuiz);
    }

    if (btnNextQuestion) {
        btnNextQuestion.addEventListener('click', () => {
            if (currentIndex + 1 < questions.length) {
                currentIndex += 1;
                renderQuestion();
            } else {
                showResults();
            }
        });
    }

    if (btnRetryQuiz) {
        btnRetryQuiz.addEventListener('click', () => {
            resultScreen.classList.add('d-none');
            startScreen.classList.remove('d-none');
        });
    }
})();
