/* ============================================================
   Shared "Actions" handling (with confirm modal) for the
   admin Users, Citizens, and Volunteers pages.
   Backend: admin/actions/user_actions.php
   ============================================================ */

const USER_ACTION_CONFIG = {
  approve: {
    title: 'Approve Registration?',
    message: 'This will activate the account and allow the user to log in.',
    icon: 'fa-solid fa-check',
    type: 'success',
    confirmText: 'Approve',
  },
  reject: {
    title: 'Reject Registration?',
    message: 'This registration will be marked as rejected.',
    icon: 'fa-solid fa-xmark',
    type: 'danger',
    confirmText: 'Reject',
  },
  suspend: {
    title: 'Suspend User?',
    message: 'This user will be blocked from logging in until reactivated.',
    icon: 'fa-solid fa-ban',
    type: 'warning',
    confirmText: 'Suspend',
  },
  activate: {
    title: 'Cancel Archive / Restore User?',
    message: 'This will return the archived account to active status.',
    icon: 'fa-solid fa-rotate-left',
    type: 'success',
    confirmText: 'Restore',
  },
  make_volunteer: {
    title: 'Approve as Volunteer?',
    message: 'This citizen account will be converted into a volunteer account.',
    icon: 'fa-solid fa-hands-holding-circle',
    type: 'primary',
    confirmText: 'Approve',
  },
  archive: {
    title: 'Archive User?',
    message: 'This user will be moved to Archived and hidden from the active list. You can restore it anytime.',
    icon: 'fa-solid fa-box-archive',
    type: 'warning',
    confirmText: 'Archive',
  },
  delete: {
    title: 'Delete User Permanently?',
    message: 'This hard-deletes the archived account and cannot be undone.',
    icon: 'fa-solid fa-trash',
    type: 'danger',
    confirmText: 'Delete',
  },
};

function userAction(userId, action) {
  const cfg = USER_ACTION_CONFIG[action] || {
    title: 'Are you sure?',
    message: 'Please confirm this action.',
    icon: 'fa-solid fa-circle-question',
    type: 'primary',
    confirmText: 'Confirm',
  };
  confirmAction(cfg, () => runUserAction(userId, action));
}

async function runUserAction(userId, action) {
  const res = await apiRequest(BASE_URL + '/admin/actions/user_actions.php', {
    method: 'POST',
    body: { user_id: userId, action },
  });
  showToast(res.message, res.success ? 'success' : 'danger');
  if (res.success) setTimeout(() => location.reload(), 900);
}
