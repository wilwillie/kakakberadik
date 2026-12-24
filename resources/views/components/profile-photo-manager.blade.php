<div class="profile-photo-frame">
    <x-avatar
        :member="$member"
        class="profile-avatar"
    />

    <details class="profile-photo-menu">
        <summary
            class="icon-button profile-photo-edit"
            aria-label="Kelola foto profil"
            title="Kelola foto profil"
        >
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M12 20h9" />
                <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z" />
            </svg>
        </summary>

        <div class="profile-photo-options glass">
            <form
                method="POST"
                action="{{ route('dashboard.photo') }}"
                enctype="multipart/form-data"
                class="profile-photo-form"
                data-action="profile-photo"
            >
                @csrf
                <label class="photo-option">
                    <input
                        type="file"
                        name="photo"
                        accept="image/jpeg,image/png,image/webp,image/heic,image/heif,.heic,.heif"
                        required
                    >
                    <span>Pilih dari galeri</span>
                </label>
                <button class="button" type="submit">Simpan foto</button>
            </form>

            @if ($member->photo_path)
                <form
                    method="POST"
                    action="{{ route('dashboard.photo.delete') }}"
                >
                    @csrf
                    @method('DELETE')
                    <button class="text-danger" type="submit">
                        Hapus foto saat ini
                    </button>
                </form>
            @endif
        </div>
    </details>
</div>
