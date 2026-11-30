<div class="modal fade" id="ftConfirmModal" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="ftConfirmModalTitle" aria-describedby="ftConfirmModalMessage" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 18px;">
            <div class="modal-header border-0 pb-1">
                <h2 class="modal-title fs-5 fw-bold ft-text-wrap" id="ftConfirmModalTitle" data-confirm-title>Xác nhận thao tác</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng hộp thoại"></button>
            </div>
            <div class="modal-body pt-2">
                <div class="p-2.5 px-3 rounded-3 mb-3 fw-semibold small ft-text-wrap d-none"
                     style="background-color: var(--ft-surface); border: 1px solid var(--ft-border);"
                     data-confirm-target></div>
                <p id="ftConfirmModalMessage" class="mb-0 text-muted small ft-text-wrap" data-confirm-message>
                    Bạn có chắc chắn muốn tiếp tục?
                </p>
                <div class="ft-pending-banner mt-3 d-none" data-confirm-pending role="status">
                    <i class="bi bi-hourglass-split mt-1 flex-shrink-0" aria-hidden="true"></i>
                    <span><strong>Chờ tích hợp:</strong> Chức năng này đang chờ kết nối hệ thống nên nút xác nhận đang tạm khóa.</span>
                </div>
            </div>
            <div class="modal-footer border-0 pt-2">
                <button type="button" class="btn btn-ft-outline" data-bs-dismiss="modal" data-confirm-cancel>Hủy</button>
                <form method="POST" action="#" data-confirm-form data-submit-loading class="m-0">
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-confirm-method>
                    <input type="hidden" name="expected_active" data-confirm-value="data-expected-active" disabled>
                    <input type="hidden" name="expected_role" data-confirm-value="data-expected-role" disabled>
                    <button type="submit" class="btn btn-danger" data-confirm-submit>
                        <span class="btn-label">Xác nhận</span>
                        <span class="btn-spinner" aria-hidden="true">
                            <span class="spinner-border spinner-border-sm"></span>
                        </span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
