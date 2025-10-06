document.addEventListener('DOMContentLoaded', function () {
    const streamContainer = document.querySelector('.stream-container');
    const loadMoreBtn = document.getElementById('load-more-btn');
    let currentPage = 1;
    let albumId = null;

    // Load the media stream on page load, checking for a specific album
    if (streamContainer) {
        albumId = streamContainer.dataset.albumId;
        loadMediaStream(albumId, currentPage, false); // Initial load
    }

    if (loadMoreBtn) {
        loadMoreBtn.addEventListener('click', () => {
            currentPage++;
            loadMediaStream(albumId, currentPage, true); // Append results
        });
    }

    const dropArea = document.getElementById('drop-area');
    const fileInput = document.getElementById('file-input');
    const progressBarContainer = document.getElementById('progress-bar-container');
    const progressBar = document.getElementById('progress-bar');

    if (dropArea) {
        // Prevent default drag behaviors
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropArea.addEventListener(eventName, preventDefaults, false);
        });

        // Highlight drop area when item is dragged over it
        ['dragenter', 'dragover'].forEach(eventName => {
            dropArea.addEventListener(eventName, highlight, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropArea.addEventListener(eventName, unhighlight, false);
        });

        // Handle dropped files
        dropArea.addEventListener('drop', handleDrop, false);

        // Open file selector when drop area is clicked
        dropArea.addEventListener('click', () => {
            fileInput.click();
        });

        // Handle file selection from input
        fileInput.addEventListener('change', () => {
            handleFiles(fileInput.files);
        });
    }

    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }

    function highlight() {
        dropArea.classList.add('highlight');
    }

    function unhighlight() {
        dropArea.classList.remove('highlight');
    }

    function handleDrop(e) {
        const dt = e.dataTransfer;
        const files = dt.files;
        handleFiles(files);
    }

    function handleFiles(files) {
        files = [...files];
        if (files.length === 0) {
            alert("No files selected.");
            return;
        }
        uploadFiles(files);
    }

    function uploadFiles(files) {
        const url = 'upload.php';
        const formData = new FormData();
        const xhr = new XMLHttpRequest();

        files.forEach(file => {
            formData.append('media[]', file);
        });

        xhr.open('POST', url, true);

        xhr.upload.addEventListener('progress', e => {
            if (e.lengthComputable) {
                const percentComplete = Math.round((e.loaded / e.total) * 100);
                updateProgress(percentComplete);
            }
        });

        xhr.addEventListener('load', () => {
            if (xhr.status === 200) {
                try {
                    const response = JSON.parse(xhr.responseText);
                    if (response.success) {
                        alert(response.message);
                        // Refresh stream only on the main page after upload
                        if(window.location.pathname.endsWith('index.php') || window.location.pathname.endsWith('/')) {
                            currentPage = 1; // Reset page
                            loadMediaStream(null, currentPage, false);
                        }
                    } else {
                        let errorMessage = response.message;
                        if (response.errors) {
                            errorMessage += "\n\nErrors:\n" + response.errors.join("\n");
                        }
                        alert(errorMessage);
                    }
                } catch (error) {
                    alert('Error parsing server response.');
                    console.error(error, xhr.responseText);
                }
            } else {
                alert(`Upload failed. Server responded with status: ${xhr.status}`);
            }
            setTimeout(() => {
                progressBarContainer.style.display = 'none';
            }, 1000);
        });

        xhr.addEventListener('error', () => {
             alert('An error occurred during the upload. Please try again.');
             progressBarContainer.style.display = 'none';
        });

        progressBarContainer.style.display = 'block';
        updateProgress(0);
        xhr.send(formData);
    }

    function updateProgress(percent) {
        progressBar.style.width = percent + '%';
        progressBar.textContent = percent + '%';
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
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const mediaItems = await response.json();

            if (!append) {
                mediaStreamContainer.innerHTML = ''; // Clear for initial load
            }

            renderMedia(mediaItems, mediaStreamContainer);

            // Show/hide the 'Load More' button
            if (mediaItems.length === 0 || mediaItems.length < 12) {
                loadMoreBtn.style.display = 'none';
            } else {
                loadMoreBtn.style.display = 'block';
            }

        } catch (error) {
            console.error("Failed to load media stream:", error);
            mediaStreamContainer.innerHTML = '<p>Error loading media. Please try again later.</p>';
        }
    }

    function renderMedia(mediaItems, container) {
        if (mediaItems.length === 0 && container.innerHTML === '') {
            container.innerHTML = '<p>No media found.</p>';
            return;
        }

        mediaItems.forEach(item => {
            const mediaDiv = document.createElement('div');
            mediaDiv.className = 'media-item';

            let mediaElement;
            const thumbSrc = `uploads/thumb/${item.filename}`;
            const videoSrc = `uploads/videos/${item.filename}`;

            if (item.mime_type.startsWith('image/')) {
                mediaElement = document.createElement('img');
                mediaElement.src = thumbSrc;
                mediaElement.alt = item.original_name;
            } else if (item.mime_type.startsWith('video/')) {
                mediaElement = document.createElement('video');
                mediaElement.src = videoSrc;
                mediaElement.controls = true;
            }

            if (mediaElement) {
                mediaElement.loading = 'lazy';
                mediaDiv.appendChild(mediaElement);
            }

            const infoDiv = document.createElement('div');
            infoDiv.className = 'media-info';
            infoDiv.innerHTML = `
                <p title="${item.original_name}">${item.original_name}</p>
                <span>by ${item.user_name}</span>
            `;

            const controlsDiv = document.createElement('div');
            controlsDiv.className = 'media-controls';

            const downloadBtn = document.createElement('a');
            downloadBtn.href = `download.php?id=${item.id}`;
            downloadBtn.className = 'control-btn download-btn';
            downloadBtn.title = 'Download';
            downloadBtn.innerHTML = '⬇';
            controlsDiv.appendChild(downloadBtn);

            const reportBtn = document.createElement('button');
            reportBtn.className = 'control-btn report-btn';
            reportBtn.title = 'Report';
            reportBtn.innerHTML = '⚠️';
            reportBtn.dataset.mediaId = item.id;
            controlsDiv.appendChild(reportBtn);

            infoDiv.appendChild(controlsDiv);
            mediaDiv.appendChild(infoDiv);

            container.appendChild(mediaDiv);
        });

        addReportEventListeners();
    }

    function addReportEventListeners() {
        // Remove old listeners to prevent duplicates
        document.querySelectorAll('.report-btn').forEach(button => {
            button.removeEventListener('click', handleReportClick);
            button.addEventListener('click', handleReportClick);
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
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ media_id: mediaId, reason: reason }),
            });

            const result = await response.json();

            if (result.success) {
                alert(result.message);
                const mediaItemToRemove = button.closest('.media-item');
                if (mediaItemToRemove) {
                    mediaItemToRemove.remove();
                }
            } else {
                alert(`Failed to report: ${result.message}`);
            }
        } catch (error) {
            console.error('Error reporting media:', error);
            alert('An error occurred while trying to report the media.');
        }
    }
});