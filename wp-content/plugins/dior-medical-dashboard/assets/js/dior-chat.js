(() => {
  'use strict';
  const esc = (value) => String(value ?? '');
  const formatSize = (bytes) => {
    const n = Number(bytes || 0);
    if (n < 1024) return n + ' B';
    if (n < 1048576) return (n / 1024).toFixed(1) + ' KB';
    return (n / 1048576).toFixed(1) + ' MB';
  };
  const formatDate = (value) => {
    if (!value) return '';
    const date = new Date(String(value).replace(' ', 'T'));
    return Number.isNaN(date.getTime()) ? String(value) : date.toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' });
  };
  function init(root) {
    if (root.dataset.chatReady === '1') return;
    root.dataset.chatReady = '1';
    const role = root.dataset.role;
    const ajax = root.dataset.ajax;
    let nonce = root.dataset.nonce;
    const list = root.querySelector('.dior-chat-contact-list');
    const count = root.querySelector('.dior-chat-count');
    const empty = root.querySelector('.dior-chat-empty-list');
    const messages = root.querySelector('.dior-chat-messages');
    const form = root.querySelector('.dior-chat-compose');
    const input = form.querySelector('textarea');
    const send = form.querySelector('.dior-chat-send');
    const attach = form.querySelector('.dior-chat-attach');
    const fileInput = form.querySelector('.dior-chat-file-input');
    const conversationField = form.querySelector('[name="conversation_id"]');
    const feedback = root.querySelector('.dior-chat-feedback');
    const newButton = root.querySelector('.dior-chat-new');
    const modal = root.querySelector('.dior-chat-modal');
    const doctorSelect = root.querySelector('.dior-chat-doctor-select');
    const threadHead = root.querySelector('.dior-chat-thread-head');
    const chatLayout = root.querySelector('.dior-chat-layout');
    let mobileBack = root.querySelector('.dior-chat-mobile-back');
    if (threadHead && !mobileBack) { mobileBack = document.createElement('button'); mobileBack.type = 'button'; mobileBack.className = 'dior-chat-mobile-back'; mobileBack.setAttribute('aria-label', 'Back to conversations'); mobileBack.innerHTML = '<i class="fas fa-arrow-left" aria-hidden="true"></i>'; threadHead.prepend(mobileBack); }
    const setMobileChatView = (showChat) => {
      if (!window.matchMedia('(max-width: 767px)').matches) return;
      root.classList.toggle('is-chat-open', showChat);
      chatLayout?.classList.toggle('is-chat-open', showChat);
      const list = root.querySelector('.dior-chat-list');
      const thread = root.querySelector('.dior-chat-thread');
      if (list) { list.hidden = showChat; list.style.setProperty('display', showChat ? 'none' : 'flex', 'important'); }
      if (thread) { thread.hidden = !showChat; thread.style.setProperty('display', showChat ? 'flex' : 'none', 'important'); }
    };
    if (mobileBack) mobileBack.addEventListener('click', () => setMobileChatView(false));
    window.addEventListener('resize', () => {
      if (window.matchMedia('(min-width: 768px)').matches) {
        root.classList.remove('is-chat-open');
        chatLayout?.classList.remove('is-chat-open');
        const list = root.querySelector('.dior-chat-list');
        const thread = root.querySelector('.dior-chat-thread');
        list?.style.removeProperty('display');
        thread?.style.removeProperty('display');
      }
    });

    // Three-dot conversation switcher removed from the chat header.
    const mobileSwitch = null;
    const mobileSwitchMenu = null;
    let conversations = [];
    let activeId = 0;
    setMobileChatView(false);
    let polling = false;
    let messageLoading = false;

    const refreshChatNonce = async () => {
      // Reload the authenticated dashboard HTML without using a cached page nonce.
      const url = new URL(window.location.href);
      url.searchParams.set('_dior_chat_nonce_refresh', String(Date.now()));
      const page = await fetch(url.toString(), { credentials: 'same-origin', cache: 'no-store', headers: { 'Cache-Control': 'no-cache' } });
      if (!page.ok) throw new Error('Unable to refresh chat security token. Please reload the page.');
      const html = await page.text();
      const parsed = new DOMParser().parseFromString(html, 'text/html');
      const freshRoot = parsed.querySelector('.dior-chat-page[data-nonce]');
      const freshNonce = freshRoot?.dataset.nonce || '';
      if (!freshNonce || freshNonce === nonce) throw new Error('Chat security token is still expired. Please reload the page.');
      nonce = freshNonce;
    };
    const request = async (action, data = {}, retry = true) => {
      const body = new URLSearchParams({ action: 'dior_chat_' + action, nonce, ...data });
      const response = await fetch(ajax, { method: 'POST', credentials: 'same-origin', cache: 'no-store', headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8', 'Cache-Control': 'no-cache' }, body });
      const json = await response.json();
      if (!json.success) {
        const message = json.data?.message || 'The request could not be completed.';
        if (retry && response.status === 403 && message.toLowerCase().includes('session expired')) {
          await refreshChatNonce();
          return request(action, data, false);
        }
        throw new Error(message);
      }
      return json.data || {};
    };
    const setFeedback = (text, isError = false) => {
      feedback.textContent = text || '';
      feedback.classList.toggle('is-error', !!isError);
    };
    const getActive = () => conversations.find((item) => Number(item.id) === Number(activeId));
    // Shared header video-call control for both dashboard roles.
    let videoButton = threadHead?.querySelector('.dior-chat-video-call');
    if (threadHead && !videoButton) {
      videoButton = document.createElement('button');
      videoButton.type = 'button';
      videoButton.className = 'dior-chat-video-call';
      videoButton.hidden = true;
      videoButton.setAttribute('aria-label', 'Video call');
      threadHead.append(videoButton);
    }
    let doctorJoinButton = threadHead?.querySelector('.dior-chat-video-join');
    if (threadHead && role === 'doctor' && !doctorJoinButton) {
      doctorJoinButton = document.createElement('button');
      doctorJoinButton.type = 'button';
      doctorJoinButton.className = 'dior-chat-video-join';
      doctorJoinButton.hidden = true;
      doctorJoinButton.innerHTML = '<i class="fas fa-video" aria-hidden="true"></i><span>Join call</span>';
      threadHead.append(doctorJoinButton);
    }
    doctorJoinButton?.addEventListener('click', () => {
      const appointment = getActive()?.latest_appointment;
      if (appointment?.video_call_enabled && appointment?.host_url) {
        window.open(appointment.host_url, '_blank', 'noopener,noreferrer');
      }
    });
    const updateVideoButton = () => {
      if (!videoButton) return;
      const appointment = getActive()?.latest_appointment;
      const validVisit = appointment && /video|telehealth/i.test(appointment.visit_type || '');
      videoButton.hidden = !validVisit;
      if (videoButton.hidden) { if (doctorJoinButton) doctorJoinButton.hidden = true; return; }
      videoButton.dataset.appointmentUid = appointment.appt_uid || '';
      if (role === 'doctor') {
        videoButton.disabled = false;
        videoButton.innerHTML = appointment.video_call_enabled ? '<i class="fas fa-video-slash" aria-hidden="true"></i><span>Disable call</span>' : '<i class="fas fa-video" aria-hidden="true"></i><span>Enable call</span>';
        videoButton.classList.toggle('is-enabled', !!appointment.video_call_enabled);
        videoButton.setAttribute('aria-label', appointment.video_call_enabled ? 'Disable patient video call' : 'Enable patient video call');
        videoButton.title = appointment.video_call_enabled ? 'Disable video call for this patient' : 'Enable video call for this patient';
        if (doctorJoinButton) {
          doctorJoinButton.hidden = !(appointment.video_call_enabled && appointment.host_url);
          doctorJoinButton.disabled = !appointment.video_call_enabled || !appointment.host_url;
        }
      } else {
        const canJoin = !!(appointment.video_call_enabled && appointment.join_url);
        videoButton.disabled = !canJoin;
        videoButton.innerHTML = '<i class="fas fa-video" aria-hidden="true"></i>';
        videoButton.classList.toggle('is-enabled', canJoin);
        videoButton.setAttribute('aria-label', canJoin ? 'Join Zoom video call' : 'Video call is not enabled by the doctor');
        videoButton.title = canJoin ? 'Join Zoom video call' : 'Ask your doctor to enable video call';
      }
    };
    videoButton?.addEventListener('click', async () => {
      const appointment = getActive()?.latest_appointment;
      if (!appointment?.appt_uid) return;
      if (role === 'patient') {
        if (appointment.video_call_enabled && appointment.join_url) window.open(appointment.join_url, '_blank', 'noopener,noreferrer');
        return;
      }
      const next = appointment.video_call_enabled ? '0' : '1';
      videoButton.disabled = true;
      try {
        const body = new URLSearchParams({ action: 'dior_toggle_video_call', nonce: root.dataset.videoNonce || '', appointment_uid: appointment.appt_uid, enabled: next });
        const response = await fetch(ajax, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' }, body });
        const result = await response.json();
        if (!result.success) throw new Error(result.data?.message || 'Unable to update video call.');
        appointment.video_call_enabled = !!result.data.enabled;
        appointment.join_url = result.data.join_url || '';
        // Keep the host-only Zoom URL on the active doctor appointment for the separate Join Call action.
        if (role === 'doctor') appointment.host_url = result.data.doctor_start_url || appointment.host_url || '';
        setFeedback(result.data.message || (appointment.video_call_enabled ? 'Video call enabled.' : 'Video call disabled.'));
        await refreshList();
        // refreshList may replace the active conversation; restore the host URL returned by the toggle response.
        const refreshedAppointment = getActive()?.latest_appointment;
        if (role === 'doctor' && refreshedAppointment && refreshedAppointment.appt_uid === appointment.appt_uid) {
          refreshedAppointment.host_url = result.data.doctor_start_url || appointment.host_url || '';
          refreshedAppointment.video_call_enabled = !!result.data.enabled;
        }
        updateVideoButton();
      } catch (error) {
        setFeedback(error.message || 'Unable to update video call.', true);
      } finally { videoButton.disabled = false; }
    });
    const setComposer = (enabled) => {
      input.disabled = !enabled;
      send.disabled = !enabled;
      attach.disabled = !enabled;
      conversationField.value = enabled ? String(activeId) : '';
    };


    function renderList() {
      list.replaceChildren();
      list.hidden = conversations.length === 0;
      count.textContent = String(conversations.length);
      empty.hidden = conversations.length > 0;
      if (newButton) newButton.hidden = role !== 'patient' || !conversations.length;
      conversations.forEach((item) => {
        const row = document.createElement('div');
        row.className = 'dior-chat-contact-row';

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'dior-chat-contact' + (Number(item.id) === Number(activeId) ? ' is-active' : '');
        button.dataset.conversationId = String(item.id);
        const avatar = document.createElement('span');
        avatar.className = 'dior-chat-avatar';
        if (item.contact_avatar) {
          const image = document.createElement('img');
          image.src = item.contact_avatar;
          image.alt = '';
          image.loading = 'lazy';
          avatar.append(image);
        } else {
          avatar.textContent = (item.contact_name || 'D').trim().charAt(0).toUpperCase();
        }
        const copy = document.createElement('span');
        copy.className = 'dior-chat-contact-copy';
        const name = document.createElement('strong');
        name.textContent = esc(item.contact_name || (role === 'doctor' ? 'Patient' : 'Doctor'));
        const meta = document.createElement('small');
        const appt = item.latest_appointment;
        meta.textContent = item.is_directory ? 'Start a conversation' : (appt ? [appt.appt_date, appt.appt_time].filter(Boolean).join(' · ') : 'Assigned care team');
        let unread = null;
        if (item.has_unread) {
          unread = document.createElement('span');
          unread.className = 'dior-chat-unread-dot';
          unread.setAttribute('aria-label', 'Unread message');
          unread.title = 'Unread message';
        }
        const nameLine = document.createElement('span');
        nameLine.className = 'dior-chat-contact-name-line';
        nameLine.append(name);
        if (unread) nameLine.append(unread);
        copy.append(nameLine, meta);
        const arrow = document.createElement('span');
        arrow.className = 'dior-chat-contact-arrow';
        arrow.textContent = '›';
        button.append(avatar, copy, arrow);
        button.addEventListener('click', async () => {
          if (item.is_directory) {
            button.disabled = true;
            try {
              const result = await request('start', { patient_id: String(item.patient_id) });
              await refreshList();
              await openConversation(Number(result.conversation_id));
            } catch (error) {
              setFeedback(error.message || 'Unable to start this conversation.', true);
            } finally {
              button.disabled = false;
            }
            return;
          }
          openConversation(Number(item.id));
        });
        row.append(button);
        list.append(row);
      });
    }

    function renderMessages(rows) {
      messages.replaceChildren();
      if (!rows.length) {
        const welcome = document.createElement('div');
        welcome.className = 'dior-chat-welcome';
        const icon = document.createElement('i');
        icon.className = 'far fa-comment-dots';
        const strong = document.createElement('strong');
        strong.textContent = 'No messages yet';
        const p = document.createElement('p');
        p.textContent = 'Send a message to start the conversation.';
        welcome.append(icon, strong, p);
        messages.append(welcome);
        return;
      }
      let previousDay = '';
      rows.forEach((item) => {
        const own = Number(item.sender_user_id) === Number(root.dataset.userId);
        const deleted = !!item.deleted_at;
        const dateValue = new Date(String(item.created_at || '').replace(' ', 'T'));
        const dayKey = Number.isNaN(dateValue.getTime()) ? '' : dateValue.toLocaleDateString();
        if (dayKey && dayKey !== previousDay) {
          const separator = document.createElement('div');
          separator.className = 'dior-chat-date-separator';
          separator.textContent = dateValue.toLocaleDateString([], { month: 'short', day: 'numeric', year: 'numeric' });
          messages.append(separator);
          previousDay = dayKey;
        }
        const row = document.createElement('div');
        row.className = 'dior-chat-message-row' + (own ? ' is-own' : ' is-incoming');
        if (!own) {
          const avatar = document.createElement('span');
          avatar.className = 'dior-chat-message-avatar';
          const avatarImage = document.createElement('img');
          avatarImage.src = getActive()?.contact_avatar || '';
          avatarImage.alt = '';
          if (avatarImage.src) avatar.append(avatarImage);
          else avatar.textContent = (getActive()?.contact_name || 'D').trim().charAt(0).toUpperCase();
          row.append(avatar);
        }
        const bubble = document.createElement('article');
        bubble.className = 'dior-chat-bubble' + (own ? ' is-own' : '') + (deleted ? ' is-deleted' : '');
        bubble.dataset.messageId = String(item.id);
        if (item.message_type === 'file' && item.attachment_id && !deleted) {
          const file = document.createElement('a');
          file.className = 'dior-chat-file-card';
          file.href = item.download_url || '#';
          file.setAttribute('download', '');
          const icon = document.createElement('i');
          icon.className = 'far fa-file-lines';
          const details = document.createElement('span');
          const filename = document.createElement('strong');
          filename.textContent = esc(item.original_name || 'Shared document');
          const size = document.createElement('small');
          size.textContent = formatSize(item.file_size);
          details.append(filename, size);
          const download = document.createElement('i');
          download.className = 'fas fa-download';
          file.append(icon, details, download);
          bubble.append(file);
        } else {
          const p = document.createElement('p');
          p.textContent = esc(item.message || '');
          bubble.append(p);
        }
        const time = document.createElement('time');
        time.textContent = formatDate(item.created_at) + (item.edited_at && !deleted ? ' · edited' : '');
        bubble.append(time);
        if (own && !deleted) {
          const actions = document.createElement('div');
          actions.className = 'dior-chat-message-actions';
          if (item.message_type !== 'file') {
            const edit = document.createElement('button');
            edit.type = 'button';
            edit.textContent = 'Edit';
            edit.dataset.action = 'edit';
            edit.dataset.messageId = String(item.id);
            actions.append(edit);
          }
          const remove = document.createElement('button');
          remove.type = 'button';
          remove.textContent = 'Delete';
          remove.dataset.action = 'delete';
          remove.dataset.messageId = String(item.id);
          actions.append(remove);
          bubble.append(actions);
        }
        row.append(bubble);
        messages.append(row);
      });
      messages.scrollTop = messages.scrollHeight;
    }

    async function loadMessages(silent = false) {
      if (!activeId || messageLoading) return;
      messageLoading = true;
      const requestedId = activeId;
      if (!silent) {
        messages.innerHTML = '<div class="dior-chat-loading">Loading conversation…</div>';
      }
      try {
        const data = await request('get', { conversation_id: requestedId });
        if (Number(activeId) !== Number(requestedId)) return;
        renderMessages(data.messages || []);
      } catch (error) {
        if (!silent) {
          messages.innerHTML = '';
          const note = document.createElement('div');
          note.className = 'dior-chat-error';
          note.textContent = error.message;
          messages.append(note);
        }
      } finally {
        messageLoading = false;
      }
    }

    async function openConversation(id) {
      activeId = Number(id);
      setMobileChatView(true);
      const item = getActive();
      if (!item) return;
      item.has_unread = false;
      renderList();
      root.querySelectorAll('.dior-chat-contact').forEach((button) => button.classList.toggle('is-active', Number(button.dataset.conversationId) === activeId));
      root.querySelector('.dior-chat-current-name').textContent = item.contact_name || (role === 'doctor' ? 'Patient' : 'Doctor');
      root.querySelector('.dior-chat-current-meta').textContent = item.latest_appointment ? [item.latest_appointment.appt_date, item.latest_appointment.appt_time, item.latest_appointment.status].filter(Boolean).join(' · ') : 'Assigned care team';
      const headerAvatar = root.querySelector('.dior-chat-thread-head .dior-chat-avatar');
      if (headerAvatar) {
        headerAvatar.replaceChildren();
        if (item.contact_avatar) { const image = document.createElement('img'); image.src = item.contact_avatar; image.alt = ''; headerAvatar.append(image); }
        else { headerAvatar.innerHTML = '<i class="fas fa-user"></i>'; }
      }
      setComposer(true);
      updateVideoButton();
      setFeedback('');
      await loadMessages(false);
    }

    async function refreshList() {
      if (polling) return;
      polling = true;
      try {
        const data = await request('list');
        conversations = [...(data.conversations || []), ...(role === 'doctor' ? (data.available_patients || []) : [])];
        updateVideoButton();
        if (doctorSelect) {
          const previous = doctorSelect.value;
          doctorSelect.replaceChildren(new Option('Select doctor', ''));
          (data.available_doctors || []).forEach((doctor) => doctorSelect.add(new Option(doctor.name, String(doctor.id))));
          if (previous) doctorSelect.value = previous;
        }
        if (!conversations.some((item) => Number(item.id) === Number(activeId))) activeId = 0;
        renderList();
        const firstConversation = conversations.find((item) => !item.is_directory);
        if (!activeId && firstConversation && !window.matchMedia('(max-width: 767px)').matches) await openConversation(Number(firstConversation.id));
          if (!conversations.length) {
          setComposer(false);
          root.querySelector('.dior-chat-current-name').textContent = role === 'doctor' ? 'No patient selected' : 'No doctor assigned';
          root.querySelector('.dior-chat-current-meta').textContent = '';
          messages.innerHTML = '<div class="dior-chat-welcome"><i class="far fa-comments"></i><strong>No conversations yet</strong><p>' + (role === 'doctor' ? 'Patients will appear here when an appointment or assignment is available.' : 'Your doctor must be assigned before you can start a conversation.') + '</p></div>';
        }
      } catch (error) {
        if (!conversations.length) {
          list.textContent = error.message;
          empty.hidden = true;
        }
      } finally {
        polling = false;
      }
    }

    if (mobileSwitch && mobileSwitchMenu) {
      const closeConversationMenu = () => {
        mobileSwitchMenu.hidden = true;
        mobileSwitch.setAttribute('aria-expanded', 'false');
      };
      const buildConversationMenu = () => {
        mobileSwitchMenu.replaceChildren();
        if (!conversations.length) {
          const emptyOption = document.createElement('p');
          emptyOption.className = 'dior-chat-switch-empty';
          emptyOption.textContent = 'No other conversations available.';
          mobileSwitchMenu.append(emptyOption);
          return;
        }
        conversations.forEach((item) => {
          const option = document.createElement('button');
          option.type = 'button';
          option.className = 'dior-chat-mobile-switch-item' + (Number(item.id) === Number(activeId) ? ' is-active' : '');
          option.setAttribute('role', 'menuitem');
          option.setAttribute('aria-current', Number(item.id) === Number(activeId) ? 'true' : 'false');

          const avatar = document.createElement('span');
          avatar.className = 'dior-chat-switch-avatar';
          if (item.contact_avatar) {
            const image = document.createElement('img');
            image.src = item.contact_avatar;
            image.alt = '';
            image.loading = 'lazy';
            avatar.append(image);
          } else {
            avatar.textContent = (item.contact_name || (role === 'doctor' ? 'Patient' : 'Doctor')).trim().charAt(0).toUpperCase();
          }

          const details = document.createElement('span');
          details.className = 'dior-chat-switch-details';
          const name = document.createElement('strong');
          name.textContent = item.contact_name || (role === 'doctor' ? 'Patient' : 'Doctor');
          const preview = document.createElement('small');
          preview.textContent = item.last_message || 'No messages yet';
          const meta = document.createElement('small');
          meta.className = 'dior-chat-switch-time';
          meta.textContent = item.last_message_at ? formatDate(item.last_message_at) : 'Conversation';
          details.append(name, preview, meta);
          option.append(avatar, details);

          if (item.has_unread) {
            const dot = document.createElement('span');
            dot.className = 'dior-chat-unread-dot';
            dot.setAttribute('aria-label', 'Unread messages');
            option.append(dot);
          }
          option.addEventListener('click', async () => {
            closeConversationMenu();
            if (Number(item.id) !== Number(activeId)) await openConversation(Number(item.id));
          });
          mobileSwitchMenu.append(option);
        });
      };

      mobileSwitch.addEventListener('click', (event) => {
        event.stopPropagation();
        const shouldOpen = mobileSwitchMenu.hidden;
        if (shouldOpen) buildConversationMenu();
        mobileSwitchMenu.hidden = !shouldOpen;
        mobileSwitch.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
      });
      mobileSwitchMenu.addEventListener('click', (event) => event.stopPropagation());
      document.addEventListener('click', (event) => {
        if (!threadHead.contains(event.target)) closeConversationMenu();
      });
      document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !mobileSwitchMenu.hidden) {
          closeConversationMenu();
          mobileSwitch.focus();
        }
      });
    }

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const message = input.value.trim();
      if (!activeId || !message) return;
      send.disabled = true;
      setFeedback('Sending…');
      try {
        await request('send', { conversation_id: String(activeId), message });
        input.value = '';
        setFeedback('Message sent.');
        await loadMessages(true);
        await refreshList();
      } catch (error) {
        setFeedback(error.message, true);
      } finally {
        send.disabled = !activeId;
        input.focus();
      }
    });

    // Branded modal for editing and deleting messages.
    let actionModal = root.querySelector('.dior-chat-action-modal');
    if (!actionModal) {
      actionModal = document.createElement('div');
      actionModal.className = 'dior-chat-action-modal';
      actionModal.hidden = true;
      actionModal.innerHTML = '<div class="dior-chat-action-backdrop"></div><section class="dior-chat-action-card" role="dialog" aria-modal="true" aria-labelledby="dior-chat-action-title"><button type="button" class="dior-chat-action-close" aria-label="Close">&times;</button><h3 id="dior-chat-action-title">Edit message</h3><p class="dior-chat-action-description">Update the message in this conversation.</p><textarea class="dior-chat-action-input" maxlength="5000" rows="4"></textarea><div class="dior-chat-action-error" role="alert"></div><div class="dior-chat-action-buttons"><button type="button" class="dior-chat-action-cancel">Cancel</button><button type="button" class="dior-chat-action-confirm">Save changes</button></div></section>';
      root.append(actionModal);
    }
    const actionTitle = actionModal.querySelector('#dior-chat-action-title');
    const actionDescription = actionModal.querySelector('.dior-chat-action-description');
    const actionInput = actionModal.querySelector('.dior-chat-action-input');
    const actionError = actionModal.querySelector('.dior-chat-action-error');
    const actionConfirm = actionModal.querySelector('.dior-chat-action-confirm');
    let pendingAction = null;
    const closeActionModal = () => { actionModal.hidden = true; pendingAction = null; actionConfirm.disabled = false; };
    actionModal.querySelectorAll('.dior-chat-action-close,.dior-chat-action-cancel,.dior-chat-action-backdrop').forEach((el) => el.addEventListener('click', closeActionModal));
    messages.addEventListener('click', (event) => {
      const target = event.target instanceof Element ? event.target : event.target?.parentElement;
      const actionButton = target?.closest('button[data-action][data-message-id]');
      // On touch devices, first tap on an own message reveals its actions.
      if (window.matchMedia('(hover: none)').matches && !actionButton) {
        const tappedBubble = target?.closest('.dior-chat-bubble.is-own');
        if (tappedBubble) {
          messages.querySelectorAll('.dior-chat-bubble.is-actions-open').forEach((bubble) => {
            if (bubble !== tappedBubble) bubble.classList.remove('is-actions-open');
          });
          tappedBubble.classList.toggle('is-actions-open');
          return;
        }
        messages.querySelectorAll('.dior-chat-bubble.is-actions-open').forEach((bubble) => bubble.classList.remove('is-actions-open'));
      }
      const button = actionButton;
      if (!button || !activeId || !messages.contains(button)) return;
      event.preventDefault();
      event.stopPropagation();
      const bubble = button.closest('.dior-chat-bubble');
      const id = button.dataset.messageId;
      const action = button.dataset.action;
      pendingAction = { action, id, conversationId: activeId, oldText: bubble?.querySelector('p')?.textContent || '' };
      actionError.textContent = '';
      if (action === 'edit') {
        actionTitle.textContent = 'Edit message';
        actionDescription.textContent = 'Make your changes and save the updated message.';
        actionInput.hidden = false;
        actionInput.value = pendingAction.oldText;
        actionConfirm.textContent = 'Save changes';
        actionConfirm.className = 'dior-chat-action-confirm';
      } else if (action === 'delete') {
        actionTitle.textContent = 'Delete message?';
        actionDescription.textContent = 'This message will be replaced with a deleted-message notice. This action cannot be undone.';
        actionInput.hidden = true;
        actionInput.value = '';
        actionConfirm.textContent = 'Delete message';
        actionConfirm.className = 'dior-chat-action-confirm is-danger';
      } else return;
      actionModal.hidden = false;
      if (action === 'edit') { actionInput.focus(); actionInput.setSelectionRange(actionInput.value.length, actionInput.value.length); }
      else actionConfirm.focus();
    });
    actionConfirm.addEventListener('click', async () => {
      if (!pendingAction) return;
      const task = { ...pendingAction };
      const updated = actionInput.value.trim();
      if (task.action === 'edit' && (!updated || updated.length > 5000)) { actionError.textContent = 'Please enter a message (maximum 5,000 characters).'; actionInput.focus(); return; }
      if (task.action === 'edit' && updated === task.oldText) { closeActionModal(); return; }
      actionConfirm.disabled = true;
      actionConfirm.textContent = task.action === 'edit' ? 'Saving…' : 'Deleting…';
      actionError.textContent = '';
      try {
        await request(task.action, { conversation_id: String(task.conversationId), message_id: String(task.id), ...(task.action === 'edit' ? { message: updated } : {}) });
        closeActionModal();
        setFeedback(task.action === 'edit' ? 'Message updated.' : 'Message deleted.');
        await loadMessages(true);
        await refreshList();
      } catch (error) {
        actionError.textContent = error.message || 'The action could not be completed.';
        actionConfirm.disabled = false;
        actionConfirm.textContent = task.action === 'edit' ? 'Save changes' : 'Delete message';
      }
    });
    actionInput.addEventListener('keydown', (event) => { if ((event.ctrlKey || event.metaKey) && event.key === 'Enter') actionConfirm.click(); });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !actionModal.hidden) closeActionModal(); });

    attach.addEventListener('click', () => fileInput.click());
    fileInput.addEventListener('change', async () => {
      if (!fileInput.files || !fileInput.files[0] || !activeId) return;
      const file = fileInput.files[0];
      if (file.size > 10 * 1024 * 1024) {
        setFeedback('File must be 10 MB or smaller.', true);
        fileInput.value = '';
        return;
      }
      const body = new FormData();
      body.append('action', 'dior_chat_upload');
      body.append('nonce', nonce);
      body.append('conversation_id', String(activeId));
      body.append('chat_file', file);
      attach.disabled = true;
      setFeedback('Uploading document…');
      try {
        const response = await fetch(ajax, { method: 'POST', credentials: 'same-origin', body });
        const result = await response.json();
        if (!result.success) throw new Error(result.data?.message || 'Document upload failed.');
        setFeedback('Document shared.');
        await loadMessages(true);
        await refreshList();
      } catch (error) { setFeedback(error.message, true); }
      finally { attach.disabled = !activeId; fileInput.value = ''; }
    });

    if (newButton && modal) {
      const closeModal = () => { modal.hidden = true; };
      newButton.addEventListener('click', () => {
        if (!doctorSelect || !doctorSelect.options.length || doctorSelect.options.length <= 1) {
          setFeedback('No doctor is currently assigned to your account.', true);
          return;
        }
        modal.hidden = false;
      });
      modal.querySelector('.dior-chat-modal-close').addEventListener('click', closeModal);
      modal.querySelector('.dior-chat-modal-cancel').addEventListener('click', closeModal);
      modal.querySelector('.dior-chat-modal-backdrop').addEventListener('click', closeModal);
      modal.querySelector('.dior-chat-modal-start').addEventListener('click', async () => {
        const doctorId = doctorSelect.value;
        if (!doctorId) { setFeedback('Select a doctor first.', true); return; }
        try {
          const result = await request('start', { doctor_id: doctorId });
          closeModal();
          await refreshList();
          await openConversation(Number(result.conversation_id));
        } catch (error) { setFeedback(error.message, true); }
      });
    }

    setComposer(false);
    refreshList();
    const messageTimer = window.setInterval(() => { if (activeId && !document.hidden) loadMessages(true); }, 2000);
    const listTimer = window.setInterval(() => { if (!document.hidden) refreshList(); }, 5000);
    root.addEventListener('dior-chat-destroy', () => { clearInterval(messageTimer); clearInterval(listTimer); }, { once: true });
  }

  function boot() { document.querySelectorAll('.dior-chat-page').forEach(init); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
  document.addEventListener('click', (event) => {
    if (event.target.closest('[data-tab="chat"],[data-tab="doc-chat"]')) window.setTimeout(boot, 100);
  });
})();