
/* MENGAMBIL ELEMEN HTML */

const uploadForm = document.getElementById("uploadForm");

const fotoInput = document.getElementById("foto");

const previewContainer =
    document.getElementById("previewContainer");

const summarySection =
    document.getElementById("summarySection");

const summaryContent =
    document.getElementById("summaryContent");

const closeSummary =
    document.getElementById("closeSummary");


/* MENAMPILKAN PREVIEW FOTO */

fotoInput.addEventListener("change", function() {

    previewContainer.innerHTML = "";

    const files = Array.from(this.files);

    // Maksimal 5 foto
    if (files.length > 5) {

        alert("Maksimal hanya boleh mengunggah 5 foto.");

        this.value = "";

        return;

    }

    // Memeriksa setiap foto
    for (const file of files) {

        const allowedTypes = [
            "image/jpeg",
            "image/png"
        ];

        // Memeriksa format
        if (!allowedTypes.includes(file.type)) {

            alert("Format foto harus JPG atau PNG.");

            this.value = "";
            previewContainer.innerHTML = "";

            return;

        }

        // Memeriksa ukuran maksimal 5 MB
        if (file.size > 5 * 1024 * 1024) {

            alert(
                "Ukuran setiap foto maksimal 5 MB."
            );

            this.value = "";
            previewContainer.innerHTML = "";

            return;

        }

    }

    // Menampilkan foto
    files.forEach(function(file) {

        const reader = new FileReader();

        reader.onload = function(event) {

            const previewItem = document.createElement("div");

            previewItem.className = "preview-item";

            const image = document.createElement("img");

            image.src = event.target.result;

            image.alt = "Preview " + file.name;

            const fileName = document.createElement("p");

            fileName.textContent = file.name;

            previewItem.appendChild(image);
            previewItem.appendChild(fileName);

            previewContainer.appendChild(previewItem);

        };

        reader.readAsDataURL(file);

    });

});


/* FORM DIKIRIM KE upload.php */
// Validasi utama dan penyimpanan dilakukan kembali di server oleh upload.php.


/* MENUTUP RINGKASAN */

if (closeSummary && summarySection) {
    closeSummary.addEventListener("click", function() {
        summarySection.hidden = true;
    });
}
