import { L, createMap } from './lib/map';

const form = document.getElementById('complaint-form');

if (form) {
    initComplaintForm(form);
}

function initComplaintForm(form) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const mapConfig = JSON.parse(form.dataset.map);
    const maxUploadBytes = Number(form.dataset.maxUploadKb) * 1024;

    const field = (name) => form.querySelector(`[name="${name}"]`);
    const tokenInput = field('upload_token');
    const latInput = field('latitude');
    const lngInput = field('longitude');
    const sourceInput = field('location_source');
    const categorySelect = field('category_id');

    const photoInput = document.getElementById('photo');
    const photoPreview = document.getElementById('photo-preview');
    const photoStatus = document.getElementById('photo-status');
    const locationStatus = document.getElementById('location-status');
    const locateButton = document.getElementById('use-my-location');
    const submitButton = document.getElementById('submit-complaint');
    const formError = document.getElementById('form-error');

    const dialog = document.getElementById('duplicate-dialog');
    const duplicateList = document.getElementById('duplicate-list');
    const duplicateError = document.getElementById('duplicate-error');

    const map = createMap(document.getElementById('location-map'), mapConfig);
    let marker = null;
    let busy = false;
    let checkedKey = null; // duplicate check already done for this photo + place + category
    let pendingKey = null;

    // After a validation error the server sends old values back: restore them.
    if (latInput.value && lngInput.value) {
        setLocation(Number(latInput.value), Number(lngInput.value), sourceInput.value || 'manual');
        locationStatus.textContent = 'Location restored. Check the pin before submitting.';
    }
    if (tokenInput.value) {
        photoStatus.textContent = 'Your photo is already uploaded. Choose another file only if you want to replace it.';
    }

    map.on('click', (event) => {
        setLocation(event.latlng.lat, event.latlng.lng, 'manual');
        locationStatus.textContent = 'Pin placed. Drag it to adjust.';
    });
    photoInput.addEventListener('change', handlePhoto);
    locateButton.addEventListener('click', () => requestBrowserLocation(true));
    form.addEventListener('submit', handleSubmit);
    document.getElementById('duplicate-cancel').addEventListener('click', () => dialog.close());
    document.getElementById('duplicate-different').addEventListener('click', () => {
        checkedKey = pendingKey;
        dialog.close();
        form.requestSubmit();
    });

    function setLocation(lat, lng, source, recenter = true) {
        latInput.value = lat.toFixed(7);
        lngInput.value = lng.toFixed(7);
        sourceInput.value = source;

        if (marker) {
            marker.setLatLng([lat, lng]);
        } else {
            marker = L.marker([lat, lng], { draggable: true }).addTo(map);
            marker.on('dragend', () => {
                const position = marker.getLatLng();
                setLocation(position.lat, position.lng, 'manual', false);
                locationStatus.textContent = 'Pin moved. This exact spot will be used.';
            });
        }

        if (recenter) {
            map.setView([lat, lng], Math.max(map.getZoom(), 17));
        }
    }

    function citizenPlacedPin() {
        return sourceInput.value === 'manual' && latInput.value !== '';
    }

    async function handlePhoto() {
        const file = photoInput.files[0];
        if (!file) {
            return;
        }

        hideError();
        if (file.size > maxUploadBytes) {
            photoStatus.textContent = `This photo is too large. The limit is ${Math.round(maxUploadBytes / 1048576)} MB.`;
            photoInput.value = '';
            return;
        }

        photoPreview.src = URL.createObjectURL(file);
        photoPreview.classList.remove('hidden');
        photoStatus.textContent = 'Uploading and checking your photo…';
        tokenInput.value = '';
        checkedKey = null;
        setBusy(true);

        const body = new FormData();
        body.append('photo', file);

        try {
            const data = await postToServer(form.dataset.uploadUrl, body);
            tokenInput.value = data.token;
            photoStatus.textContent = 'Photo uploaded.';

            if (citizenPlacedPin()) {
                locationStatus.textContent = 'Keeping the pin you placed.';
            } else if (data.exif) {
                setLocation(data.exif.latitude, data.exif.longitude, 'exif');
                locationStatus.textContent = 'Location read from your photo. Check the pin and drag it if it is wrong.';
            } else {
                locationStatus.textContent = 'This photo has no location data. Trying your device location…';
                requestBrowserLocation(false);
            }
        } catch (error) {
            photoStatus.textContent = error.message;
            photoInput.value = '';
            photoPreview.classList.add('hidden');
        } finally {
            setBusy(false);
        }
    }

    function requestBrowserLocation(askedByUser) {
        if (!('geolocation' in navigator) || !window.isSecureContext) {
            locationStatus.textContent =
                'Your browser cannot share its location on this page. Tap the map to place the pin where the problem is.';
            return;
        }

        locationStatus.textContent = 'Getting your current location…';
        navigator.geolocation.getCurrentPosition(
            (position) => {
                if (!askedByUser && citizenPlacedPin()) {
                    return; // never move a pin the citizen placed by hand
                }
                setLocation(position.coords.latitude, position.coords.longitude, 'browser');
                locationStatus.textContent =
                    `Using your current location (accurate to about ${Math.round(position.coords.accuracy)} m). ` +
                    'If you are not standing at the problem, drag the pin to the right place.';
            },
            () => {
                locationStatus.textContent =
                    'We could not get your location. Tap the map to place the pin where the problem is.';
            },
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 },
        );
    }

    async function handleSubmit(event) {
        hideError();

        if (busy) {
            event.preventDefault();
            showError('Please wait a moment and try again.');
            return;
        }
        if (!tokenInput.value) {
            event.preventDefault();
            showError('Please add a photo of the problem.');
            return;
        }
        if (!latInput.value || !lngInput.value) {
            event.preventDefault();
            showError('Please set the location on the map.');
            return;
        }

        const option = categorySelect.selectedOptions[0];
        const checksDuplicates = option && option.dataset.checksDuplicates === '1';
        const key = [tokenInput.value, latInput.value, lngInput.value, categorySelect.value].join('|');

        if (!checksDuplicates || checkedKey === key) {
            submitButton.disabled = true; // stop double submits; the browser now posts the form
            return;
        }

        event.preventDefault();
        setBusy(true);

        try {
            const data = await postToServer(form.dataset.duplicateUrl, {
                upload_token: tokenInput.value,
                category_id: categorySelect.value,
                latitude: latInput.value,
                longitude: lngInput.value,
            });
            setBusy(false);

            if (data.matches.length === 0) {
                checkedKey = key;
                form.requestSubmit();
                return;
            }

            pendingKey = key;
            showMatches(data.matches);
        } catch (error) {
            setBusy(false);
            showError(error.message);
        }
    }

    function showMatches(matches) {
        duplicateList.replaceChildren();
        duplicateError.classList.add('hidden');

        // Build elements with textContent (never innerHTML) so server text cannot inject HTML.
        matches.forEach((match) => {
            const item = document.createElement('li');
            item.className = 'flex flex-col gap-3 rounded-lg border border-slate-200 p-3 sm:flex-row sm:items-center';

            const image = document.createElement('img');
            image.src = match.image_url;
            image.alt = `Photo of complaint ${match.reference}`;
            image.className = 'h-24 w-full rounded-md object-cover sm:w-32';

            const details = document.createElement('div');
            details.className = 'flex-1 text-sm';
            const title = document.createElement('p');
            title.className = 'font-semibold';
            title.textContent = `${match.reference} · ${match.status}`;
            const meta = document.createElement('p');
            meta.className = 'text-slate-500';
            meta.textContent = `${match.distance_meters} m away · ${match.similarity}% similar photo · reported ${match.reported}`;
            details.append(title, meta);

            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn-secondary';
            button.textContent = 'Yes, this is the same problem';
            button.addEventListener('click', () => supportExisting(match.support_url, button));

            item.append(image, details, button);
            duplicateList.append(item);
        });

        dialog.showModal();
    }

    async function supportExisting(url, button) {
        button.disabled = true;
        duplicateError.classList.add('hidden');

        try {
            const data = await postToServer(url, {
                upload_token: tokenInput.value,
                latitude: latInput.value,
                longitude: lngInput.value,
            });
            window.location.assign(data.redirect);
        } catch (error) {
            duplicateError.textContent = error.message;
            duplicateError.classList.remove('hidden');
            button.disabled = false;
        }
    }

    async function postToServer(url, payload) {
        const headers = {
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
        };
        let body = payload;

        if (!(payload instanceof FormData)) {
            headers['Content-Type'] = 'application/json';
            body = JSON.stringify(payload);
        }

        let response;
        try {
            response = await fetch(url, { method: 'POST', headers, body, credentials: 'same-origin' });
        } catch {
            throw new Error('Network problem. Check your internet connection and try again.');
        }

        const data = await response.json().catch(() => ({}));

        if (response.ok) {
            return data;
        }
        if (response.status === 413) {
            throw new Error('That photo is too large for the server. Please choose a smaller one.');
        }
        if (response.status === 419) {
            throw new Error('Your session has expired. Please reload the page.');
        }
        if (response.status === 429) {
            throw new Error('Too many attempts. Please wait a minute and try again.');
        }
        if (data.errors) {
            throw new Error(Object.values(data.errors).flat()[0]);
        }
        throw new Error(data.message || 'Something went wrong. Please try again.');
    }

    function setBusy(value) {
        busy = value;
        submitButton.disabled = value;
    }

    function showError(message) {
        formError.textContent = message;
        formError.classList.remove('hidden');
    }

    function hideError() {
        formError.textContent = '';
        formError.classList.add('hidden');
    }
}