<!DOCTYPE html>
<html lang="ru">
    <head>
        <meta charset="utf-8">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="Временное хранение PDF и DOCX документов на 24 часа.">
        <title>Загрузка документов — Filekeep</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <header class="site-header">
            <div class="container page-container d-flex align-items-center justify-content-between gap-3">
                <a href="/" class="brand" aria-label="Filekeep — главная"><span class="brand-mark" aria-hidden="true">f.</span>filekeep<span class="brand-dot">.</span></a>
                <span class="header-caption">Документы. Только на время.</span>
            </div>
        </header>
        <main class="container page-container">
            <div class="page-heading">
                <span class="eyebrow">ВРЕМЕННОЕ ХРАНИЛИЩЕ</span>
                <h1>Файлы здесь.<br class="d-sm-none"> Ничего лишнего.</h1>
                <p>Загрузите документы — мы сохраним их на 24 часа.<br class="d-none d-md-block"> Затем они будут удалены автоматически.</p>
            </div>
            <div class="row g-4 align-items-start">
                <section class="col-lg-8" aria-labelledby="upload-title">
                    <div class="card upload-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center gap-3 mb-4">
                                <h2 id="upload-title" class="section-title mb-0">Загрузка документов</h2>
                                <span class="badge format-badge">PDF / DOCX</span>
                            </div>
                            <div id="drop-zone" class="drop-zone">
                                <div class="upload-symbol" aria-hidden="true">
                                    <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4m-5 5 5-5 5 5M4 15v4a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-4"/></svg>
                                </div>
                                <h3>Перетащите файлы сюда</h3>
                                <p>или выберите их на устройстве</p>
                                <label class="btn btn-primary choose-button" for="file-input">Выбрать файлы</label>
                                <input id="file-input" class="file-input" type="file" multiple accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document" aria-label="Выбрать PDF или DOCX файлы" aria-describedby="file-hint">
                                <div id="file-hint" class="file-hint">PDF и DOCX · до 10 МБ на файл</div>
                            </div>
                            <div id="file-errors" class="alert alert-danger mt-3 mb-0 d-none" role="alert"></div>
                            <div class="selection-heading d-flex justify-content-between align-items-center gap-3">
                                <h3 class="mb-0">Выбранные файлы <span id="file-count" class="count-badge">0</span></h3>
                                <button id="clear-files" class="btn btn-link p-0 d-none" type="button">Очистить</button>
                            </div>
                            <div id="empty-selection" class="empty-selection">Пока здесь пусто. Добавьте первый документ.</div>
                            <ul id="file-list" class="list-group list-group-flush" aria-label="Выбранные документы"></ul>
                            <div class="upload-footer">
                                <p id="selection-summary" class="mb-0" role="status" aria-live="polite">Файлы не выбраны</p>
                                <button id="upload-button" data-url="{{ route('documents.store') }}" class="btn btn-primary" type="button" disabled>Загрузить файлы</button>
                            </div>
                            <div id="upload-notice" class="alert alert-info mt-3 mb-0 d-none" role="status"></div>
                        </div>
                    </div>
                    <p class="below-card">Загружая документы, учитывайте срок хранения: восстановить удалённый файл не получится.</p>
                </section>
                <aside class="col-lg-4" aria-labelledby="storage-title">
                    <div class="retention-card">
                        <span class="eyebrow">БЕЗ ЛИШНИХ ЗАБОТ</span>
                        <div class="retention-time">24<span>часа</span></div>
                        <h2 id="storage-title">Нужное время.<br>Свободное место.</h2>
                        <p>Документы не копятся в хранилище. У каждого файла есть свой срок.</p>
                        <hr>
                        <ul class="storage-rules">
                            <li><span class="rule-icon" aria-hidden="true">◷</span><div><h3>Удаление по расписанию</h3><p>Через 24 часа после загрузки.</p></div></li>
                            <li><span class="rule-icon" aria-hidden="true">×</span><div><h3>Вы управляете файлами</h3><p>Ненужное можно удалить раньше.</p></div></li>
                            <li><span class="rule-icon" aria-hidden="true">✉</span><div><h3>Уведомление об удалении</h3><p>На настроенный email-адрес.</p></div></li>
                        </ul>
                    </div>
                    <div class="format-note"><span class="note-icon" aria-hidden="true">i</span><p>Только документы<br><span>Поддерживаются файлы .pdf и .docx</span></p></div>
                </aside>
            </div>
            <footer class="page-footer"><span>filekeep.</span><span>Меньше файлов. Больше порядка.</span></footer>
        </main>
    </body>
</html>
