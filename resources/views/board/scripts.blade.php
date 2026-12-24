{{-- JS cơ bản: mở/đóng popup modal, dropdown và ẩn số chuông thông báo khi bấm --}}
<script>
  function openModal(modalId) {
    const el = document.getElementById(modalId);
    if (el) el.classList.remove('hidden');
  }

  function closeModal(modalId) {
    const el = document.getElementById(modalId);
    if (el) el.classList.add('hidden');
  }

  function toggleElement(elementId) {
    const el = document.getElementById(elementId);
    if (el) el.classList.toggle('hidden');
  }

  // Mở danh sách thông báo và xóa số thông báo chưa đọc
  function toggleNotifications() {
    toggleElement('notificationsDropdown');

    const badge = document.getElementById('notificationsBadge');
    if (badge) {
      badge.remove();
      const meta = document.querySelector('meta[name="csrf-token"]');
      const csrf = meta ? meta.getAttribute('content') : '';
      fetch('{{ route('notifications.read-all') }}', {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': csrf,
          Accept: 'application/json',
        },
      });
    }
  }

  // Đóng các menu dropdown khi bấm ra ngoài
  document.addEventListener('click', function (e) {
    const dropdownIds = ['userMenuDropdown', 'workspaceSelectDropdown', 'notificationsDropdown'];
    for (const id of dropdownIds) {
      const menu = document.getElementById(id);
      const isBell = id === 'notificationsDropdown' && e.target.closest('[onclick*="toggleNotifications"]');
      if (menu && !menu.contains(e.target) && !e.target.closest('[onclick*="' + id + '"]') && !isBell) {
        menu.classList.add('hidden');
      }
    }
  });
</script>
