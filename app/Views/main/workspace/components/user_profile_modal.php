<!-- Global Workspace User Detail Profile Modal Pop-up -->
<div class="modal fade" id="wsUserProfileModal" tabindex="-1" aria-labelledby="wsUserProfileModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content border-0 rounded-4 overflow-hidden shadow-lg">
            <div class="modal-header border-0 text-white py-3 px-4" style="background: linear-gradient(135deg, #052244 0%, #082f5c 60%, #0c4d91 100%);">
                <div class="d-flex align-items-center gap-3 min-w-0">
                    <div id="wsUpmAvatar" class="rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 48px; height: 48px; background: rgba(255,255,255,0.16); border: 2px solid rgba(255,255,255,0.28); font-size: 18px;">
                        U
                    </div>
                    <div class="min-w-0">
                        <h5 class="modal-title h6 fw-bold text-white mb-0 text-truncate" id="wsUserProfileModalLabel">Detail Profil Pengguna</h5>
                        <div id="wsUpmSubhead" class="small text-white-50 text-truncate">@username &bull; Memuat data...</div>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white flex-shrink-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body p-3 p-md-4 bg-light" id="wsUserProfileModalBody">
                <div class="text-center py-5 text-muted">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <p class="small mb-0">Memuat profil pengguna...</p>
                </div>
            </div>

            <div class="modal-footer bg-white border-top py-2 px-4 d-flex justify-content-between align-items-center">
                <a href="#" id="wsUpmAdminLink" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold d-none">
                    <i class="fas fa-external-link-alt me-1"></i> Kelola di Dashboard Admin
                </a>
                <button type="button" class="btn btn-sm btn-secondary rounded-pill px-4 ms-auto fw-semibold" data-bs-dismiss="modal">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<script>
window.BEGAWI_WS_USER_PROFILE_BASE = <?= json_encode(rtrim(site_url('workspace/user-profile'), '/')) ?>;
</script>
