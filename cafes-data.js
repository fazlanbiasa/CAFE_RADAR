// cafes-data.js
// Data kafe client-side (fallback jika DB tidak tersedia)
// Struktur minimal: id (string|number), slug, nama, lokasi, telepon, deskripsi, harga_min, harga_max, jam_buka, jam_buka_weekend, gambar, folder_foto

window.cafesData = [
  {
    id: 1,
    slug: "kopi-nusantara",
    nama: "Kopi Nusantara",
    lokasi: "Jl. Kenangan No. 10, Jakarta",
    telepon: "+6281234567890",
    deskripsi: "Kedai kopi dengan biji pilihan Indonesia, suasana nyaman untuk bekerja dan bersantai.",
    harga_min: 25000,
    harga_max: 75000,
    jam_buka: "08:00 - 22:00 WIB",
    jam_buka_weekend: "09:00 - 23:00 WIB",
    gambar: "https://placehold.co/1200x500?text=Kopi+Nusantara",
    folder_foto: ""
  },
  {
    id: 2,
    slug: "senja-coffee",
    nama: "Senja Coffee",
    lokasi: "Jl. Senja Indah No. 5, Bandung",
    telepon: "+628111234567",
    deskripsi: "Racikan kopi spesialti dengan dessert homemade, cocok untuk hangout sore.",
    harga_min: 20000,
    harga_max: 65000,
    jam_buka: "08:00 - 22:00 WIB",
    jam_buka_weekend: "09:00 - 23:00 WIB",
    gambar: "https://placehold.co/1200x500?text=Senja+Coffee",
    folder_foto: ""
  }
];
