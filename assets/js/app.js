document.querySelector('.nav-toggle')?.addEventListener('click', event => {
  const nav = document.querySelector('.main-nav');
  const open = nav.classList.toggle('open');
  document.body.classList.toggle('nav-open', open);
  event.currentTarget.setAttribute('aria-expanded', String(open));
});

document.querySelectorAll('.flash button').forEach(button => {
  button.addEventListener('click', () => button.parentElement.remove());
});

document.querySelectorAll('select[data-auto-submit]').forEach(select => {
  select.addEventListener('change', () => select.form?.requestSubmit());
});

const photoDialog = document.querySelector('[data-photo-dialog]');
const photoDialogTriggers = document.querySelectorAll('[data-photo-dialog-open]');
if (photoDialog && photoDialogTriggers.length) {
  const photoList = photoDialog.querySelector('.photo-dialog-list');
  const photoPreviewPanel = photoDialog.querySelector('.photo-dialog-preview-panel');
  const cameraPanel = photoDialog.querySelector('[data-photo-camera]');
  const cameraVideo = photoDialog.querySelector('[data-photo-camera-video]');
  const cameraPreview = photoDialog.querySelector('[data-photo-camera-preview]');
  const cameraStatus = photoDialog.querySelector('[data-photo-camera-status]');
  const cameraCapture = photoDialog.querySelector('[data-photo-camera-capture]');
  const cameraRetake = photoDialog.querySelector('[data-photo-camera-retake]');
  const cameraCancel = photoDialog.querySelector('[data-photo-camera-cancel]');
  const cameraForm = photoDialog.querySelector('[data-photo-camera-form]');
  const cameraInput = photoDialog.querySelector('[data-photo-camera-native]');
  let cameraStream = null;
  let cameraBlob = null;
  let cameraObjectUrl = null;

  const stopCamera = () => {
    if (cameraStream) {
      cameraStream.getTracks().forEach(track => track.stop());
      cameraStream = null;
    }
    cameraVideo.srcObject = null;
    cameraBlob = null;
    if (cameraObjectUrl) {
      URL.revokeObjectURL(cameraObjectUrl);
      cameraObjectUrl = null;
    }
    cameraPreview.hidden = true;
    cameraPreview.removeAttribute('src');
    cameraVideo.hidden = false;
    cameraCapture.textContent = 'Capture photo';
    cameraCapture.disabled = true;
    cameraRetake.hidden = true;
  };

  const closeCamera = () => {
    stopCamera();
    cameraPanel.hidden = true;
    photoList.hidden = false;
    photoPreviewPanel.hidden = false;
    cameraStatus.textContent = '';
  };

  const openCamera = async () => {
    if (!cameraPanel.hidden) return;
    cameraPanel.hidden = false;
    photoList.hidden = true;
    photoPreviewPanel.hidden = true;
    cameraStatus.textContent = 'Requesting camera access…';

    if (!navigator.mediaDevices?.getUserMedia) {
      cameraStatus.textContent = 'This browser cannot open the camera. Use Upload from device instead.';
      return;
    }

    try {
      cameraStream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 1280 } },
        audio: false
      });
      if (cameraPanel.hidden) {
        stopCamera();
        return;
      }
      cameraVideo.srcObject = cameraStream;
      await cameraVideo.play().catch(() => {});
      cameraStatus.textContent = '';
      cameraCapture.disabled = false;
      cameraCapture.focus();
    } catch (error) {
      cameraStatus.textContent = 'Camera access was blocked. Allow camera permission, or use Upload from device instead.';
      cameraCapture.disabled = true;
    }
  };

  const submitCameraPhoto = () => {
    if (!cameraBlob || !cameraInput || !cameraForm) return;
    if (typeof DataTransfer !== 'function') {
      cameraStatus.textContent = 'This browser cannot submit the captured photo. Use Upload from device instead.';
      return;
    }
    const file = new File([cameraBlob], 'camera-photo.jpg', { type: 'image/jpeg' });
    const transfer = new DataTransfer();
    transfer.items.add(file);
    cameraInput.files = transfer.files;
    stopCamera();
    cameraForm.submit();
  };

  photoDialogTriggers.forEach(trigger => trigger.addEventListener('click', () => photoDialog.showModal()));
  photoDialog.querySelectorAll('[data-photo-dialog-close]').forEach(button => {
    button.addEventListener('click', () => photoDialog.close());
  });
  photoDialog.addEventListener('click', event => {
    if (event.target === photoDialog) photoDialog.close();
  });
  photoDialog.addEventListener('close', closeCamera);
  photoDialog.querySelectorAll('[data-photo-upload]').forEach(input => {
    input.addEventListener('change', () => {
      if (input.files?.length && input.form) input.form.submit();
    });
  });

  photoDialog.querySelector('[data-photo-camera-open]')?.addEventListener('click', () => {
    if (window.matchMedia('(pointer: coarse)').matches && cameraInput) {
      cameraInput.click();
      return;
    }
    openCamera();
  });

  cameraInput?.addEventListener('change', () => {
    if (cameraInput.files?.length && cameraForm) cameraForm.submit();
  });

  cameraCapture?.addEventListener('click', () => {
    if (cameraBlob) {
      submitCameraPhoto();
      return;
    }
    if (!cameraVideo.videoWidth || !cameraVideo.videoHeight) return;

    const side = Math.min(cameraVideo.videoWidth, cameraVideo.videoHeight);
    const size = Math.min(side, 1000);
    const canvas = document.createElement('canvas');
    canvas.width = size;
    canvas.height = size;
    const context = canvas.getContext('2d');
    context.translate(size, 0);
    context.scale(-1, 1);
    context.drawImage(
      cameraVideo,
      (cameraVideo.videoWidth - side) / 2,
      (cameraVideo.videoHeight - side) / 2,
      side,
      side,
      0,
      0,
      size,
      size
    );
    canvas.toBlob(blob => {
      if (!blob) {
        cameraStatus.textContent = 'The photo could not be captured. Please try again.';
        return;
      }
      cameraBlob = blob;
      if (cameraObjectUrl) URL.revokeObjectURL(cameraObjectUrl);
      cameraObjectUrl = URL.createObjectURL(blob);
      cameraPreview.src = cameraObjectUrl;
      cameraPreview.hidden = false;
      cameraVideo.hidden = true;
      cameraCapture.textContent = 'Use photo';
      cameraCapture.disabled = false;
      cameraRetake.hidden = false;
      cameraStatus.textContent = '';
    }, 'image/jpeg', 0.88);
  });

  cameraRetake?.addEventListener('click', () => {
    cameraBlob = null;
    if (cameraObjectUrl) {
      URL.revokeObjectURL(cameraObjectUrl);
      cameraObjectUrl = null;
    }
    cameraPreview.hidden = true;
    cameraPreview.removeAttribute('src');
    cameraVideo.hidden = false;
    cameraCapture.textContent = 'Capture photo';
    cameraCapture.disabled = false;
    cameraRetake.hidden = true;
  });

  cameraCancel?.addEventListener('click', closeCamera);
}

const passwordDialog = document.querySelector('[data-password-dialog]');
if (passwordDialog) {
  const passwordDialogTitle = passwordDialog.querySelector('#password-dialog-title');
  const changeView = passwordDialog.querySelector('[data-password-change-view]');
  const resetView = passwordDialog.querySelector('[data-password-reset-view]');
  const successView = passwordDialog.querySelector('[data-password-success-view]');
  const changeForm = passwordDialog.querySelector('[data-password-change-form]');
  const resetForm = passwordDialog.querySelector('[data-password-reset-form]');
  const changeError = passwordDialog.querySelector('[data-password-change-error]');
  const resetError = passwordDialog.querySelector('[data-password-reset-error]');
  const sendButton = passwordDialog.querySelector('[data-password-send]');
  const resetStatus = passwordDialog.querySelector('[data-password-reset-status]');
  const successMessage = passwordDialog.querySelector('[data-password-success-message]');

  const setPasswordMessage = (element, message = '') => {
    if (!element) return;
    element.textContent = message;
    element.hidden = message === '';
  };

  const maskPasswordFields = () => {
    passwordDialog.querySelectorAll('.password-field input').forEach(input => {
      input.type = 'password';
    });
    passwordDialog.querySelectorAll('[data-toggle-password]').forEach(button => {
      button.textContent = 'Show';
    });
  };

  const showChangeView = () => {
    changeView.hidden = false;
    resetView.hidden = true;
    successView.hidden = true;
    passwordDialogTitle.textContent = 'Change password';
    setPasswordMessage(changeError);
    setPasswordMessage(resetError);
    setPasswordMessage(resetStatus);
    changeForm.reset();
    resetForm.reset();
    resetForm.hidden = true;
    sendButton.hidden = false;
    sendButton.disabled = false;
    sendButton.textContent = 'Email me a code';
    maskPasswordFields();
  };

  const openPasswordDialog = () => {
    showChangeView();
    passwordDialog.showModal();
    window.setTimeout(() => passwordDialog.querySelector('#password-current')?.focus(), 40);
  };

  document.querySelectorAll('[data-password-dialog-open]').forEach(trigger => {
    trigger.addEventListener('click', event => {
      event.preventDefault();
      openPasswordDialog();
    });
  });

  passwordDialog.querySelectorAll('[data-password-dialog-close]').forEach(button => {
    button.addEventListener('click', () => passwordDialog.close());
  });

  passwordDialog.addEventListener('click', event => {
    if (event.target === passwordDialog) passwordDialog.close();
  });

  passwordDialog.querySelector('[data-password-forgot]')?.addEventListener('click', () => {
    changeView.hidden = true;
    resetView.hidden = false;
    successView.hidden = true;
    passwordDialogTitle.textContent = 'Reset with email code';
    setPasswordMessage(resetError);
    setPasswordMessage(resetStatus);
    sendButton.focus();
  });

  passwordDialog.querySelector('[data-password-back]')?.addEventListener('click', showChangeView);
  passwordDialog.querySelector('[data-password-done]')?.addEventListener('click', () => passwordDialog.close());

  const postPasswordAction = async (form, body) => {
    const endpoint = form.getAttribute('action') || window.location.href;
    const response = await fetch(endpoint, {
      method: 'POST',
      body,
      headers: { Accept: 'application/json' },
      credentials: 'same-origin'
    });
    let payload = null;
    try {
      payload = await response.json();
    } catch (error) {
      payload = null;
    }
    if (!response.ok || !payload?.ok) {
      throw new Error(payload?.message || 'Something went wrong. Please try again.');
    }
    return payload;
  };

  const showPasswordSuccess = payload => {
    passwordDialogTitle.textContent = 'Change password';
    changeView.hidden = true;
    resetView.hidden = true;
    successView.hidden = false;
    successMessage.textContent = payload.message;
    passwordDialog.querySelector('[data-password-done]')?.focus();
  };

  changeForm.addEventListener('submit', async event => {
    event.preventDefault();
    setPasswordMessage(changeError);
    const button = changeForm.querySelector('button[type=submit]');
    const label = button.textContent;
    button.disabled = true;
    button.textContent = 'Updating...';
    try {
      const payload = await postPasswordAction(changeForm, new FormData(changeForm));
      changeForm.reset();
      maskPasswordFields();
      showPasswordSuccess(payload);
    } catch (error) {
      setPasswordMessage(changeError, error.message);
    } finally {
      button.disabled = false;
      button.textContent = label;
    }
  });

  sendButton.addEventListener('click', async () => {
    setPasswordMessage(resetError);
    const label = sendButton.textContent;
    sendButton.disabled = true;
    sendButton.textContent = 'Sending...';
    const body = new FormData(resetForm);
    body.set('action', 'forgot-send');
    try {
      const payload = await postPasswordAction(resetForm, body);
      setPasswordMessage(resetStatus, payload.message);
      sendButton.hidden = true;
      resetForm.hidden = false;
      resetForm.querySelector('#password-code')?.focus();
    } catch (error) {
      setPasswordMessage(resetError, error.message);
    } finally {
      sendButton.disabled = false;
      sendButton.textContent = label;
    }
  });

  resetForm.addEventListener('submit', async event => {
    event.preventDefault();
    setPasswordMessage(resetError);
    const button = resetForm.querySelector('button[type=submit]');
    const label = button.textContent;
    button.disabled = true;
    button.textContent = 'Resetting...';
    try {
      const payload = await postPasswordAction(resetForm, new FormData(resetForm));
      resetForm.reset();
      maskPasswordFields();
      showPasswordSuccess(payload);
    } catch (error) {
      setPasswordMessage(resetError, error.message);
    } finally {
      button.disabled = false;
      button.textContent = label;
    }
  });
}

const observer = new IntersectionObserver(entries => {
  entries.forEach(entry => entry.isIntersecting && entry.target.classList.add('visible'));
}, { threshold: 0.08 });
document.querySelectorAll('.reveal').forEach(element => observer.observe(element));

const dialog = document.querySelector('.confirm-dialog');
let pendingForm = null;
document.querySelectorAll('[data-confirm-form]').forEach(button => {
  button.addEventListener('click', () => {
    pendingForm = document.getElementById(button.dataset.confirmForm);
    dialog?.showModal();
  });
});
dialog?.addEventListener('close', () => {
  if (dialog.returnValue === 'confirm' && pendingForm) pendingForm.submit();
  pendingForm = null;
});

document.querySelectorAll('[data-toggle-password]').forEach(button => {
  button.addEventListener('click', () => {
    const input = document.getElementById(button.dataset.togglePassword);
    if (!input) return;
    const revealing = input.type === 'password';
    input.type = revealing ? 'text' : 'password';
    button.textContent = revealing ? 'Hide' : 'Show';
  });
});

const getLiveState = (startValue, endValue) => {
  const now = Date.now();
  const start = new Date(startValue).getTime();
  const end = new Date(endValue).getTime();
  if (now < start) return 'upcoming';
  if (now < end) return 'ongoing';
  return 'completed';
};

const liveLabels = { upcoming: 'Upcoming', ongoing: 'Ongoing', completed: 'Completed' };

const updateLiveExperience = () => {
  document.querySelectorAll('[data-live-status]').forEach(element => {
    if (element.classList.contains('status-pending') || element.classList.contains('status-completed')) return;
    const state = getLiveState(element.dataset.start, element.dataset.end);
    element.classList.remove('status-upcoming', 'status-ongoing', 'status-completed');
    element.classList.add('status-' + state);
    element.textContent = liveLabels[state];

    const timeline = element.parentElement?.querySelector('.live-timeline');
    if (timeline) {
      [...timeline.children].forEach((step, index) => {
        const stepState = ['upcoming', 'ongoing', 'completed'][index];
        step.classList.toggle('active', stepState === state);
      });
    }
  });

  document.querySelectorAll('[data-live-countdown]').forEach(element => {
    const pageStatus = document.querySelector('[data-live-status]');
    if (pageStatus?.classList.contains('status-completed')) {
      element.textContent = 'Event complete';
      return;
    }
    const state = getLiveState(element.dataset.start, element.dataset.end);
    if (state === 'completed') {
      element.textContent = 'Event complete';
      return;
    }
    const target = new Date(state === 'upcoming' ? element.dataset.start : element.dataset.end).getTime();
    const distance = Math.max(0, target - Date.now());
    const days = Math.floor(distance / 86400000);
    const hours = Math.floor((distance % 86400000) / 3600000);
    const minutes = Math.floor((distance % 3600000) / 60000);
    const prefix = state === 'upcoming' ? 'Starts in ' : 'Ends in ';
    element.textContent = prefix + (days ? days + 'd ' : '') + hours + 'h ' + minutes + 'm';
  });

};

updateLiveExperience();
setInterval(updateLiveExperience, 5000);

const imageInput = document.querySelector('[data-image-input]');
const imagePreview = document.querySelector('[data-image-preview]');
const fileDrop = imageInput?.closest('.file-drop');

const previewImage = file => {
  if (!file || !file.type.startsWith('image/') || !imagePreview) return;
  const objectUrl = URL.createObjectURL(file);
  imagePreview.innerHTML = '';
  const image = document.createElement('img');
  image.src = objectUrl;
  image.alt = 'Selected event image preview';
  image.onload = () => URL.revokeObjectURL(objectUrl);
  imagePreview.appendChild(image);
};

imageInput?.addEventListener('change', () => previewImage(imageInput.files?.[0]));
fileDrop?.addEventListener('dragover', event => {
  event.preventDefault();
  fileDrop.classList.add('dragging');
});
fileDrop?.addEventListener('dragleave', () => fileDrop.classList.remove('dragging'));
fileDrop?.addEventListener('drop', event => {
  event.preventDefault();
  fileDrop.classList.remove('dragging');
  const file = event.dataTransfer?.files?.[0];
  if (!file || !imageInput) return;
  const transfer = new DataTransfer();
  transfer.items.add(file);
  imageInput.files = transfer.files;
  previewImage(file);
});

const liveEventSurface = document.querySelector('[data-event-status-url]');
let lastRemoteState = document.querySelector('[data-live-status]')?.classList.contains('status-completed')
  ? 'completed'
  : null;

const pollEventStatus = async () => {
  if (!liveEventSurface || document.hidden) return;
  try {
    const response = await fetch(liveEventSurface.dataset.eventStatusUrl, {
      headers: { Accept: 'application/json' },
      cache: 'no-store'
    });
    if (!response.ok) return;
    const event = await response.json();
    const status = liveEventSurface.querySelector('[data-live-status]');
    if (status && event.state) {
      status.classList.remove('status-pending', 'status-upcoming', 'status-ongoing', 'status-completed');
      status.classList.add('status-' + event.state);
      status.textContent = event.label;
      const timeline = liveEventSurface.querySelector('.live-timeline');
      [...(timeline?.children || [])].forEach((step, index) => {
        step.classList.toggle('active', ['upcoming', 'ongoing', 'completed'][index] === event.state);
      });
    }
    const justCompleted = lastRemoteState !== 'completed' && event.state === 'completed';
    lastRemoteState = event.state;
    // Only redirect when the event completes while the attendee is viewing it.
    // Already-completed events show the regular feedback invitation instead.
    if (event.feedback_url && justCompleted) {
      window.location.href = event.feedback_url;
    }
  } catch {
    // The PHP-rendered status remains available if a background refresh fails.
  }
};

if (liveEventSurface) {
  pollEventStatus();
  setInterval(pollEventStatus, 5000);
}

const feedbackWatcher = document.querySelector('[data-feedback-check-url]');
let feedbackBaselineSet = false;
let initialFeedbackUrl = null;

const pollAvailableFeedback = async () => {
  if (!feedbackWatcher || document.hidden) return;
  try {
    const response = await fetch(feedbackWatcher.dataset.feedbackCheckUrl, {
      headers: { Accept: 'application/json' },
      cache: 'no-store'
    });
    if (!response.ok) return;
    const result = await response.json();
    if (!feedbackBaselineSet) {
      // Never redirect away from a page the attendee just opened; remember
      // any feedback that was already waiting.
      initialFeedbackUrl = result.feedback_url || null;
      feedbackBaselineSet = true;
      return;
    }
    if (result.feedback_url && result.feedback_url !== initialFeedbackUrl) {
      window.location.href = result.feedback_url;
    }
  } catch {
    // Keep the current page usable if the background check is unavailable.
  }
};

if (feedbackWatcher) {
  pollAvailableFeedback();
  setInterval(pollAvailableFeedback, 5000);
}

document.querySelectorAll("[data-print]").forEach(button => button.addEventListener("click", () => window.print()));

// Admin camera and image scanning.
(() => {
  const form = document.querySelector('#scan-form');
  if (!form) return; // Scanner controls are present only on the admin check-in page.
  const message = document.querySelector('#scan-message');
  const start = document.querySelector('#start-camera');
  const stop = document.querySelector('#stop-camera');
  let scanner, active = false, busy = false;
  const hasEvent = () => {
    if (document.querySelector('#scan-event').value) return true;
    message.textContent = 'Choose an event first.';
    document.querySelector('#scan-event').focus();
    return false;
  };
  const end = async () => {
    if (active) { await scanner.stop(); active = false; }
    stop.hidden = true; start.hidden = false;
  };
  const found = async value => {
    if (busy) return;
    busy = true;
    document.querySelector('#scan-code').value = value;
    message.textContent = 'Pass scanned. Verifying…';
    try { await end(); } catch { /* Continue with the scanned result. */ }
    form.requestSubmit();
  };
  start.addEventListener('click', async () => {
    if (!hasEvent() || active) return;
    if (!window.isSecureContext || !navigator.mediaDevices) {
      message.textContent = 'Camera access needs HTTPS or localhost. Use Scan an image or enter the pass code.';
      return;
    }
    try {
      scanner ||= new Html5Qrcode('qr-reader');
      await scanner.start({ facingMode: 'environment' }, { fps: 8, qrbox: { width: 220, height: 220 } }, found);
      active = true; start.hidden = true; stop.hidden = false;
      message.textContent = 'Hold the QR code inside the frame.';
    } catch { message.textContent = 'Camera unavailable. Allow camera access, scan an image, or enter the code.'; }
  });
  stop.addEventListener('click', () => end().catch(() => { message.textContent = 'Reload this page to reset the camera.'; }));
  document.querySelector('#scan-file').addEventListener('change', async event => {
    const file = event.target.files[0];
    if (!file || !hasEvent()) return;
    try {
      await end();
      scanner ||= new Html5Qrcode('qr-reader');
      const result = await scanner.scanFile(file, true);
      await found(result);
    } catch { busy = false; message.textContent = 'No readable QR found. Try a clear image or enter the printed code.'; }
    event.target.value = '';
  });
})();
