/*!
 * Color mode toggler for Bootstrap's docs (https://getbootstrap.com/)
 * Copyright 2011-2024 The Bootstrap Authors
 * Licensed under the Creative Commons Attribution 3.0 Unported License.
 */

(() => {
    'use strict'

    const getStoredTheme = () => localStorage.getItem('theme')
    const setStoredTheme = theme => localStorage.setItem('theme', theme)

    const getPreferredTheme = () => {
        const storedTheme = getStoredTheme()
        if (storedTheme) {
            return storedTheme
        }

        return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'
    }

    const setTheme = theme => {
        if (theme === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches) {
            document.documentElement.setAttribute('data-bs-theme', 'dark')
        } else {
            document.documentElement.setAttribute('data-bs-theme', theme)
        }
    }

    setTheme(getPreferredTheme())

    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        const storedTheme = getStoredTheme()
        if (storedTheme !== 'light' && storedTheme !== 'dark') {
            setTheme(getPreferredTheme())
        }
    })

    window.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-bs-theme-value]')
            .forEach(toggle => {
                toggle.addEventListener('click', () => {
                    const theme = toggle.getAttribute('data-bs-theme-value')
                    setStoredTheme(theme)
                    setTheme(theme)
                })
            })
    })
})();


document.addEventListener('DOMContentLoaded', function () {
    const streamContainer = document.querySelector('.stream-container');
    const loadMoreBtn = document.getElementById('load-more-btn');
    let currentPage = 1;
    let albumId = null;

    // Load the media stream on page load
    if (streamContainer) {
        albumId = streamContainer.dataset.albumId;
        loadMediaStream(albumId, currentPage, false);
    }

    if (loadMoreBtn) {
        loadMoreBtn.addEventListener('click', () => {
            currentPage++;
            loadMediaStream(albumId, currentPage, true);
        });
    }

    // --- Upload functionality ---
    const dropArea = document.getElementById('drop-area');
    const fileInput = document.getElementById('file-input');
    const progressBarContainer = document.getElementById('progress-bar-container');
    const progressBar = document.getElementById('progress-bar');

    if (dropArea) {
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropArea.addEventListener(eventName, preventDefaults, false);
        });
        ['dragenter', 'dragover'].forEach(eventName => dropArea.classList.add('border-primary'));
        ['dragleave', 'drop'].forEach(eventName => dropArea.classList.remove('border-primary'));
        dropArea.addEventListener('drop', handleDrop, false);
        dropArea.addEventListener('click', () => fileInput.click());
        fileInput.addEventListener('change', () => handleFiles(fileInput.files));
    }

    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }

    function handleDrop(e) {
        handleFiles(e.dataTransfer.files);
    }

    function handleFiles(files) {
        if ([...files].length > 0) {
            uploadFiles([...files]);
        }
    }

    function uploadFiles(files) {
        const formData = new FormData();
        files.forEach(file => formData.append('media[]', file));

        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'upload.php', true);

        xhr.upload.addEventListener('progress', e => {
            if (e.lengthComputable) {
                const percentComplete = Math.round((e.loaded / e.total) * 100);
                updateProgress(percentComplete);
            }
        });

        xhr.addEventListener('load', () => {
            if (xhr.status === 200) {
                const response = JSON.parse(xhr.responseText);
                if (response.success) {
                    alert(response.message);
                    // Reload if on the main page
                    if (window.location.pathname.endsWith('index.php') || window.location.pathname.endsWith('/')) {
                        currentPage = 1;
                        loadMediaStream(null, currentPage, false);
                    }
                } else {
                    alert(`Upload failed: ${response.message}\n${(response.errors || []).join('\n')}`);
                }
            } else {
                alert(`Upload failed. Server responded with status: ${xhr.status}`);
            }
             setTimeout(() => {
                if(progressBarContainer) progressBarContainer.style.display = 'none';
            }, 1000);
        });

        xhr.addEventListener('error', () => {
             alert('An error occurred during the upload.');
             if(progressBarContainer) progressBarContainer.style.display = 'none';
        });

        if(progressBarContainer) progressBarContainer.style.display = 'block';
        updateProgress(0);
        xhr.send(formData);
    }

    function updateProgress(percent) {
        if(progressBar) {
            progressBar.style.width = percent + '%';
            progressBar.textContent = percent + '%';
            progressBar.setAttribute('aria-valuenow', percent);
        }
    }

    // --- Media Stream Loading ---
    async function loadMediaStream(albumId = null, page = 1, append = false) {
        const mediaStreamContainer = document.getElementById('media-stream');
        if (!mediaStreamContainer) return;

        let url = `stream.php?page=${page}`;
        if (albumId) {
            url += `&album_id=${albumId}`;
        }

        try {
            const response = await fetch(url);
            if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);

            const mediaItems = await response.json();

            if (!append) {
                mediaStreamContainer.innerHTML = '';
            }

            if (mediaItems.length === 0 && !append) {
                 mediaStreamContainer.innerHTML = '<div class="col"><p class="text-muted">No media found.</p></div>';
            } else {
                renderMedia(mediaItems, mediaStreamContainer);
            }

            if (loadMoreBtn) {
                loadMoreBtn.style.display = (mediaItems.length < 12) ? 'none' : 'inline-block';
            }

        } catch (error) {
            console.error("Failed to load media stream:", error);
            mediaStreamContainer.innerHTML = '<div class="col"><p class="text-danger">Error loading media.</p></div>';
        }
    }

    function renderMedia(mediaItems, container) {
        mediaItems.forEach(item => {
            const col = document.createElement('div');
            col.className = 'col';

            const card = document.createElement('div');
            card.className = 'card shadow-sm h-100';

            let mediaElement;
            if (item.mime_type.startsWith('image/')) {
                mediaElement = document.createElement('img');
                mediaElement.className = 'card-img-top';
                mediaElement.src = `uploads/thumb/${item.filename}`;
                mediaElement.alt = item.original_name;
            } else {
                mediaElement = document.createElement('video');
                mediaElement.className = 'card-img-top';
                mediaElement.src = `uploads/videos/${item.filename}`;
                mediaElement.controls = true;
            }
            mediaElement.style.height = '225px';
            mediaElement.style.objectFit = 'cover';
            mediaElement.loading = 'lazy';

            const cardBody = document.createElement('div');
            cardBody.className = 'card-body';

            const cardText = document.createElement('p');
            cardText.className = 'card-text text-truncate';
            cardText.textContent = item.original_name;
            cardText.title = item.original_name;

            const controlsWrapper = document.createElement('div');
            controlsWrapper.className = 'd-flex justify-content-between align-items-center';

            const btnGroup = document.createElement('div');
            btnGroup.className = 'btn-group';

            btnGroup.innerHTML = `
                <a href="download.php?id=${item.id}" type="button" class="btn btn-sm btn-outline-secondary" title="Download"><i class="bi bi-download"></i></a>
                <button type="button" class="btn btn-sm btn-outline-secondary report-btn" data-media-id="${item.id}" title="Report"><i class="bi bi-flag"></i></button>
            `;

            const smallText = document.createElement('small');
            smallText.className = 'text-muted';
            smallText.textContent = `by ${item.user_name}`;

            controlsWrapper.appendChild(btnGroup);
            controlsWrapper.appendChild(smallText);
            cardBody.appendChild(cardText);
            cardBody.appendChild(controlsWrapper);
            card.appendChild(mediaElement);
            card.appendChild(cardBody);
            col.appendChild(card);
            container.appendChild(col);
        });

        addReportEventListeners();
    }

    function addReportEventListeners() {
        document.querySelectorAll('.report-btn').forEach(button => {
            // Prevent multiple listeners on the same button during "load more"
            const newButton = button.cloneNode(true);
            button.parentNode.replaceChild(newButton, button);
            newButton.addEventListener('click', handleReportClick);
        });
    }

    async function handleReportClick(event) {
        const button = event.currentTarget;
        const mediaId = button.dataset.mediaId;
        const reason = prompt("Please provide a reason for reporting this content (e.g., 'Inappropriate', 'Spam', 'Copyright infringement'):");

        if (!reason || reason.trim() === '') {
            alert("A reason is required to report content.");
            return;
        }

        try {
            const response = await fetch('report.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ media_id: mediaId, reason: reason }),
            });

            const result = await response.json();
            alert(result.message);

            if (result.success) {
                button.closest('.col').remove();
            }
        } catch (error) {
            console.error('Error reporting media:', error);
            alert('An error occurred while trying to report the media.');
        }
    }
});