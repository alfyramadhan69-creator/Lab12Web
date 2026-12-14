async function bacaJson(response) {
    try {
        return await response.json();
    } catch (e) {
        return null; // respons bukan JSON valid
    }
}

async function loadArtikel() {
    const container = document.getElementById('daftar-artikel');
    if (!container) return;

    container.textContent = 'Memuat data...';

    try {
        const response = await fetch(container.dataset.api, {
            headers: { 'Accept': 'application/json' }
        });
        const result = await bacaJson(response);

        if (!response.ok || !result || !result.success) {
            throw new Error((result && result.message) || `HTTP ${response.status}`);
        }

        container.replaceChildren();
        result.data.forEach((artikel) => {
            const item = document.createElement('article');
            const judul = document.createElement('h3');
            const isi = document.createElement('p');

            judul.textContent = artikel.judul;
            isi.textContent = artikel.isi;
            item.append(judul, isi);
            container.appendChild(item);
        });

        if (result.data.length === 0) {
            container.textContent = 'Belum ada artikel.';
        }
    } catch (error) {
        container.textContent = 'Gagal memuat data: ' + error.message;
        console.error(error);
    }
}

async function kirimArtikel(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const container = document.getElementById('daftar-artikel');
    const pesan = document.getElementById('pesan-api');

    const payload = {
        judul: document.getElementById('judul').value.trim(),
        isi: document.getElementById('isi').value.trim()
    };

    pesan.textContent = 'Mengirim data...';

    try {
        const response = await fetch(container.dataset.api, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-Token': form.dataset.csrf
            },
            body: JSON.stringify(payload)
        });
        const result = await bacaJson(response);

        if (!response.ok || !result || !result.success) {
            throw new Error((result && result.message) || `HTTP ${response.status}`);
        }

        pesan.textContent = result.message;
        form.reset();
        await loadArtikel();
    } catch (error) {
        pesan.textContent = 'Gagal: ' + error.message;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    loadArtikel();
    const form = document.getElementById('form-artikel');
    if (form) form.addEventListener('submit', kirimArtikel);
});