# Blueprint & Spesifikasi Fitur Modul **Workspace** — HVM Digital (`internal.hvmdigital.id`)

Dokumen ini merangkum konsep, arsitektur fitur, alur integrasi, dan rancangan teknis modul **Workspace** sebagai pusat kolaborasi harian tim HVM Digital yang terhubung langsung dengan **HVM Cloud**, **AI Notulen**, **Clients**, **Service Tracker**, dan **Teams**.

---

## 1. Tujuan & Konsep Utama
Modul **Workspace** berfungsi sebagai ruang kerja terpusat (*all-in-one project & collaboration hub*) agar seluruh aktivitas eksekusi proyek klien maupun operasional internal tidak tersebar di aplikasi pihak ketiga.

### Tipe Workspace
1. **Client Workspace**
   - Terhubung langsung dengan `client_id` di modul **Clients**.
   - Otomatis mewarisi hak akses client (`Team::allowedClientIdsForSession` / `client_access_scope`).
2. **Internal Workspace**
   - Untuk kebutuhan internal perusahaan (contoh: *Operasional HVM*, *Marketing & Konten Internal*, *SOP & HR*, *R&D Produk*).
   - Dapat diatur visibilitas anggotanya (*All Team* atau *Selected Members*).

---

## 2. Struktur Halaman & Tab Workspace
Mengikuti standar UI/UX HVM Digital (*Apple-style minimalist*, mendukung **Dark/Light Mode**, dan **Mobile Friendly**), setiap Workspace memiliki 6 tab utama:

### A. Tab `Overview`
- Ringkasan status proyek, progres penyelesaian task (`%`), dan deadline terdekat.
- Daftar tim yang terlibat (*avatar bulat Teams* + role).
- *Activity Feed* terbaru (perubahan task, upload file cloud, hasil meeting, pembaruan mapping).
- Tautan cepat ke **Profil Client**, **Service Tracker**, dan **Invoice**.

### B. Tab `Tasks` (Kanban Board & List View)
- **Tampilan Ganda:** *Kanban Board* (`Backlog` &rarr; `To Do` &rarr; `In Progress` &rarr; `Review` &rarr; `Done`) dan *List View* (tabel ringkas mobile friendly).
- **Atribut Task:**
  - Judul & deskripsi detail
  - **Assignee** (anggota dari modul `Teams` + foto profil)
  - **Due Date** & **Priority** (*Low, Medium, High, Urgent*)
  - **Label Layanan** (*SEO, Web Dev, Social Media, Ads, Branding, Maintenance, Internal*)
  - **Checklist Sub-task**
  - **Lampiran File** (langsung *pick* dari **HVM Cloud** tanpa upload ganda)
  - **Komentar & `@mention`** tim
- **Sinkronisasi Otomatis:**
  - Task dapat dihubungkan ke node di tab **Mapping**.
  - Task dapat dibuat otomatis dari action items **AI Notulen**.

### C. Tab `Mapping` (Visual Mind Map & Flowchart Canvas)
Papan visual interaktif (*drag, zoom, pan, connect nodes*) untuk memetakan ide, alur kerja, maupun struktur proyek.

#### Kegunaan Utama di Agency:
1. **Website Sitemap & User Flow (Web Development)**
   - Memetakan struktur halaman & alur pengguna (`Home -> Katalog -> Detail -> Checkout -> Payment Link / WA`) sebelum masuk tahap desain & coding.
2. **SEO Topic Cluster & Keyword Mapping (SEO)**
   - Memetakan *Pillar Page* dan cabang *Supporting Articles / Keyword Turunan*, termasuk menarik daftar keyword aktif dari **Service Tracker SEO** client.
3. **Marketing Funnel & Content Pillar (Ads & Sosmed)**
   - Menyusun alur *Awareness &rarr; Consideration &rarr; Conversion* beserta cabang ide konten mingguan/bulanan.
4. **Brainstorming & Strategi Kickoff Meeting**
   - Papan ide visual saat meeting internal atau presentasi konsep ke client.
5. **SOP & Alur Kerja Internal**
   - Flowchart proses operasional (*Prospek Deal &rarr; Onboarding &rarr; Kickoff &rarr; Eksekusi &rarr; Report*).

#### Fitur Interaktif Mapping:
- Multi-map per workspace (misal: *Sitemap v1*, *SEO Cluster Q1*, *Funnel Ads*).
- **Node &rarr; Task (1 Klik):** Setiap node di canvas memiliki aksi **"+ Jadikan Task"** yang langsung membuat card di tab `Tasks` dan menyimpan referensi node-nya.
- **Attach File HVM Cloud ke Node:** Node dapat ditempeli tautan/preview file dari **HVM Cloud** (misal mockup `.webp`, PDF brief, atau dokumen referensi).
- **AI Auto-Generate Map:** Mengubah ringkasan/topik dari **AI Notulen** menjadi struktur *Mind Map* otomatis.
- **Export PNG / PDF:** Ekspor canvas siap kirim untuk kebutuhan presentasi client atau lampiran proposal.

### D. Tab `Docs / Notes` (Wiki & Brief Kolaboratif)
- Penyimpanan dokumen teks terstruktur: *Project Brief*, *SOP*, *Copywriting*, *Brand Guidelines*, dan *Catatan Teknis*.
- Mendukung formatting rapi (heading, bullet/numbered list, checklist, code block, link).
- **Import dari AI Notulen:** 1 klik untuk menyimpan ringkasan meeting menjadi dokumen permanen di Workspace.

### E. Tab `HVM Cloud Files` (Asset & File Hub)
- Terintegrasi langsung dengan penyimpanan **HVM Cloud** (`cloud_files` / folder khusus workspace atau client).
- Menampilkan daftar aset proyek (gambar, PDF, dokumen, video) lengkap dengan preview inline.
- **Zero-Duplicate Storage:** File yang di-attach ke **Task**, **Docs**, maupun **Node Mapping** menggunakan referensi file dari **HVM Cloud** yang sama.
- Mendukung unggah file langsung ke folder HVM Cloud workspace terkait (dengan opsi auto-WebP untuk aset gambar ringan).

### F. Tab `AI Notulen` (Meeting & Action Hub)
- Menampilkan seluruh riwayat **AI Notulen** yang ditautkan ke Workspace / Client ini.
- **1-Klik "Generate Tasks":** Mengekstrak daftar *Action Items* dari notulen (termasuk PIC & estimasi deadline) menjadi card di tab `Tasks`.
- **1-Klik "Generate Mapping":** Membentuk diagram *Mind Map* awal di tab `Mapping` berdasarkan topik & keputusan meeting.

---

## 3. Peta Integrasi Antar Modul

```text
[AI Notulen] ──(Generate Tasks)──▶ [Workspace: Tasks] ◀──(1-Klik Convert)── [Workspace: Mapping]
      │                                    │                                         │
      └──(Generate Map)────────────────────┼─────────────────────────────────────────┘
                                           ▼
                                  [HVM Cloud Files] ◀──(Attach File / Preview)──▶ [Docs / Notes]
                                           │
                                           ▼
                         [Clients & Service Tracker & Teams]
```

| Modul Terkait | Bentuk Integrasi |
| :--- | :--- |
| **HVM Cloud** | Folder aset per workspace/client, attach file ke Task/Mapping/Docs tanpa duplikasi. |
| **AI Notulen** | Timeline notulen di workspace, auto-extract *Action Items* ke Tasks, auto-generate *Mind Map*. |
| **Clients** | Client Workspace otomatis terhubung ke profil client; shortcut tab Workspace di halaman detail client. |
| **Service Tracker** | Tarik keyword SEO ke Mapping; opsional sinkronisasi status milestone/task ke progress tracker. |
| **Teams & Access Scope** | Assignee task memakai data `Teams`; visibilitas mengikuti `role` & `allowedClientIdsForSession`. |

---

## 4. Rancangan Skema Database (Laravel 13 / MySQL)

1. **`workspaces`**
   - `id`, `slug` (unique), `name`, `description`, `type` (`client` | `internal`), `client_id` (nullable, FK/ref ke `clients.client_id`), `cloud_folder_id` (nullable), `status` (`active` | `archived`), `created_by`, `timestamps`, `softDeletes`.
2. **`workspace_members`**
   - `id`, `workspace_id`, `team_id`, `role` (`owner` | `editor` | `viewer`), `timestamps`.
3. **`workspace_tasks`**
   - `id`, `workspace_id`, `title`, `description`, `status` (`backlog` | `todo` | `in_progress` | `review` | `done`), `priority` (`low` | `medium` | `high` | `urgent`), `service_label`, `assignee_team_id` (nullable), `due_date` (nullable), `position_order`, `checklist_json` (JSON), `cloud_file_ids` (JSON), `notulen_id` (nullable), `map_node_id` (nullable), `created_by`, `timestamps`, `softDeletes`.
4. **`workspace_task_comments`**
   - `id`, `task_id`, `team_id`, `body`, `mentions_json` (JSON), `timestamps`.
5. **`workspace_maps`**
   - `id`, `workspace_id`, `title`, `map_type` (`mindmap` | `sitemap` | `seo_cluster` | `funnel` | `flowchart`), `nodes_json` (LONGTEXT/JSON: posisi, label, warna, `cloud_file_id`, `linked_task_id`), `edges_json` (LONGTEXT/JSON), `notulen_id` (nullable), `created_by`, `updated_by`, `timestamps`, `softDeletes`.
6. **`workspace_docs`**
   - `id`, `workspace_id`, `title`, `content_html` / `content_md`, `category` (`brief` | `sop` | `copywriting` | `meeting_summary` | `other`), `notulen_id` (nullable), `created_by`, `updated_by`, `timestamps`, `softDeletes`.
7. **`workspace_activities`**
   - `id`, `workspace_id`, `team_id`, `action`, `subject_type`, `subject_id`, `summary`, `created_at`.

---

## 5. Keamanan & Hak Akses
- **Role & Permission Enforcement:** Mengikuti sistem `allowed_pages` di menu **Tools / Workspace** dan `Team::canAccessClient()` untuk *Client Workspace*.
- **Proteksi File Cloud:** Akses preview/download file di dalam Workspace tetap melewati validasi permission **HVM Cloud** yang sudah ada.
- **Soft Delete & Audit:** Penghapusan workspace, task, map, maupun doc menggunakan `SoftDeletes` serta tercatat di log aktivitas.

---

## 6. Roadmap Implementasi Bertahap

### Tahap 1 — Core MVP (Prioritas Utama)
- Halaman daftar **Workspace** (filter Client vs Internal + search + role access).
- Halaman detail Workspace dengan tab `Overview`, `Tasks` (Kanban + List), `Mapping` (Canvas interaktif + Node-to-Task), `HVM Cloud Files`, dan `AI Notulen`.
- Integrasi **AI Notulen &rarr; Generate Tasks & Generate Mapping**.
- Integrasi **Attach File HVM Cloud** di Task & Node Mapping.

### Tahap 2 — Kolaborasi & Dokumen
- Tab `Docs / Notes` kolaboratif (import summary dari AI Notulen).
- Komentar task + notifikasi `@mention` internal.
- Export **Mapping** ke PNG / PDF berlogo HVM Digital.

### Tahap 3 — Otomatisasi Lanjutan
- Sinkronisasi dua arah dengan **Service Tracker** (progres checklist & SEO topic cluster).
- Tampilan *Calendar View* untuk seluruh deadline task lintas workspace.
