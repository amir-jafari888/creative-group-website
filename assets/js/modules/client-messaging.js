const apiFor = (csrf) => async (action, method = "GET", payload = null, query = {}) => {
  const url = new URL("?page=messaging-api", window.location.href);
  url.searchParams.set("action", action);
  Object.entries(query).forEach(([key, value]) => url.searchParams.set(key, String(value)));
  const formData = payload instanceof FormData;
  const response = await fetch(url, {
    method,
    credentials: "same-origin",
    headers: {
      Accept: "application/json",
      ...(method === "POST" ? { "X-CSRF-Token": csrf } : {}),
      ...(!formData && method === "POST" ? { "Content-Type": "application/json" } : {}),
    },
    body: method === "POST" ? (formData ? payload : JSON.stringify(payload || {})) : undefined,
  });
  const data = await response.json().catch(() => ({}));
  if (!response.ok) throw new Error(data.error || "درخواست انجام نشد.");
  return data;
};

const renderConversationWorkspace = (root, isStaff) => {
  const api = apiFor(root.dataset.csrf || "");
  const thread = root.querySelector(".chat-thread");
  const form = root.querySelector(".chat-send");
  if (!thread || !form) return;
  const body = form.querySelector('[name="body"]');
  const file = form.querySelector('[name="file"]');
  const internal = form.querySelector('[name="is_internal"]');
  const conversationInput = form.querySelector('[name="conversation_id"]');
  const participantsRoot = root.querySelector('[data-conversation-participants]');
  const participantForm = root.querySelector('[data-add-participant]');
  let activeId = null;
  let olderPage = 1;
  let loading = false;

  const messageNode = (message) => {
    const article = document.createElement("article");
    article.className = "chat-message";
    const meta = document.createElement("div");
    meta.className = "chat-message-meta";
    const author = document.createElement("strong");
    author.textContent = message.sender_name || "عضو گفتگو";
    const time = document.createElement("time");
    time.textContent = message.sent_at || "";
    meta.append(author, time);
    const content = document.createElement("p");
    content.textContent = message.body || "پیوست";
    article.append(meta, content);
    const ownUser = Number(message.sender_user_id || 0) > 0 && Number(message.sender_user_id) === Number(root.dataset.userId || 0);
    const ownClient = Number(message.sender_client_id || 0) > 0 && Number(message.sender_client_id) === Number(root.dataset.clientId || 0);
    const mayManage = root.dataset.canManageMessages === '1';
    if (ownUser || ownClient || mayManage) {
      const actions = document.createElement('div'); actions.className = 'chat-message-actions';
      const edit = document.createElement('button'); edit.type = 'button'; edit.className = 'admin-button is-quiet'; edit.textContent = 'ویرایش';
      edit.addEventListener('click', async () => {
        const editor = document.createElement('textarea'); editor.value = message.body || ''; editor.maxLength = 5000; editor.setAttribute('aria-label', 'ویرایش متن پیام');
        const save = document.createElement('button'); save.type = 'button'; save.className = 'admin-button'; save.textContent = 'ذخیره';
        const cancel = document.createElement('button'); cancel.type = 'button'; cancel.className = 'admin-button is-quiet'; cancel.textContent = 'انصراف';
        actions.replaceChildren(editor, save, cancel);
        cancel.addEventListener('click', () => actions.replaceChildren(edit, remove));
        save.addEventListener('click', async () => { if (!editor.value.trim()) return; save.disabled = true; try { await api('edit-message', 'POST', { action: 'edit-message', message_id: message.id, body: editor.value.trim() }); await loadMessages(activeId); } catch (error) { showError(error); save.disabled = false; } });
      });
      const remove = document.createElement('button'); remove.type = 'button'; remove.className = 'admin-button is-danger'; remove.textContent = 'حذف';
      remove.addEventListener('click', async () => { if (!window.confirm('این پیام حذف شود؟')) return; remove.disabled = true; try { await api('delete-message', 'POST', { action: 'delete-message', message_id: message.id }); await loadMessages(activeId); } catch (error) { showError(error); remove.disabled = false; } });
      actions.append(edit, remove); article.append(actions);
    }
    if (Number(message.is_internal) === 1) {
      const flag = document.createElement("small");
      flag.className = "chat-internal-flag";
      flag.textContent = "یادداشت داخلی تیم";
      article.append(flag);
    }
    for (const attachment of message.attachments || []) {
      const link = document.createElement("a");
      link.href = "?page=messaging-api&action=download-attachment&attachment_id=" + encodeURIComponent(attachment.id);
      link.textContent = attachment.original_name || "دانلود پیوست";
      link.rel = "noopener";
      article.append(link);
    }
    return article;
  };

  const showError = (error) => {
    const notice = document.createElement("p");
    notice.className = "chat-error";
    notice.setAttribute("role", "alert");
    notice.textContent = error.message || "خطایی رخ داد.";
    thread.prepend(notice);
  };

  const loadMessages = async (id, { appendOlder = false } = {}) => {
    if (loading) return;
    loading = true;
    activeId = id;
    if (conversationInput) conversationInput.value = String(id);
    form.hidden = false;
    try {
      const nextPage = appendOlder ? olderPage + 1 : 1;
      const data = await api("messages", "GET", null, { conversation_id: id, page: nextPage, per_page: 30 });
      const nodes = (data.data || []).map(messageNode);
      if (appendOlder) {
        const anchor = thread.querySelector("[data-load-older]");
        nodes.forEach((node) => thread.insertBefore(node, anchor || thread.firstChild));
        olderPage = nextPage;
        if (nodes.length < 30 && anchor) anchor.remove();
      } else {
        thread.replaceChildren();
        olderPage = 1;
        if (nodes.length >= 30) {
          const older = document.createElement("button");
          older.type = "button";
          older.dataset.loadOlder = "true";
          older.className = "admin-button is-quiet";
          older.textContent = "بارگذاری پیام‌های قدیمی‌تر";
          older.addEventListener("click", () => loadMessages(id, { appendOlder: true }));
          thread.append(older);
        }
        nodes.forEach((node) => thread.append(node));
      }
      await api("mark-read", "POST", { action: "mark-read", conversation_id: id });
      const conversation = await api("conversation", "GET", null, { conversation_id: id });
      form.hidden = conversation.status !== 'open';
      if (isStaff && participantsRoot) {
        participantsRoot.replaceChildren();
        for (const participant of conversation.participants || []) {
          const row = document.createElement('div'); row.className = 'admin-participant-row';
          const name = document.createElement('span'); name.textContent = `${participant.display_name || 'عضو'} · ${participant.participant_role || 'عضو'}`;
          row.append(name);
          if (participant.user_id || participant.client_id) {
            const remove = document.createElement('button'); remove.type = 'button'; remove.className = 'admin-button is-danger'; remove.textContent = 'حذف';
            remove.addEventListener('click', async () => {
              remove.disabled = true;
              try { await api('remove-participant', 'POST', { action: 'remove-participant', conversation_id: id, user_id: participant.user_id || null, client_id: participant.client_id || null }); await loadMessages(id); }
              catch (error) { showError(error); remove.disabled = false; }
            });
            row.append(remove);
          }
          participantsRoot.append(row);
        }
      }
      root.querySelectorAll("[data-open-conversation]").forEach((button) => {
        button.setAttribute("aria-pressed", String(Number(button.dataset.openConversation) === id));
      });
    } catch (error) {
      showError(error);
    } finally {
      loading = false;
    }
  };

  root.querySelectorAll("[data-open-conversation]").forEach((button) => {
    button.addEventListener("click", () => loadMessages(Number(button.dataset.openConversation)));
  });

  root.querySelectorAll("[data-open-project]").forEach((button) => {
    button.addEventListener("click", async () => {
      button.disabled = true;
      try {
        const result = await api("create-conversation", "POST", {
          action: "create-conversation",
          project_id: Number(button.dataset.openProject),
        });
        await loadMessages(Number(result.conversation_id));
      } catch (error) {
        showError(error);
      } finally {
        button.disabled = false;
      }
    });
  });

  participantForm?.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!activeId) return;
    const userId = Number(participantForm.querySelector('[name="user_id"]')?.value || 0);
    if (!userId) return;
    try { await api('add-participant', 'POST', { action: 'add-participant', conversation_id: activeId, user_id: userId }); participantForm.reset(); await loadMessages(activeId); }
    catch (error) { showError(error); }
  });

  root.querySelectorAll("[data-conversation-action]").forEach((button) => {
    button.addEventListener("click", async () => {
      if (!activeId) return;
      const action = button.dataset.conversationAction;
      button.disabled = true;
      try {
        await api(action, "POST", { action, conversation_id: activeId });
        await loadMessages(activeId);
      } catch (error) {
        showError(error);
      } finally {
        button.disabled = false;
      }
    });
  });

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!activeId || !body?.value.trim() || form.dataset.sending === "true") return;
    form.dataset.sending = "true";
    const submit = form.querySelector('[type="submit"]');
    if (submit) { submit.disabled = true; submit.textContent = "در حال ارسال…"; }
    try {
      const sent = await api("send-message", "POST", {
        action: "send-message",
        conversation_id: activeId,
        body: body.value.trim(),
        is_internal: Boolean(isStaff && internal?.checked),
      });
      if (file?.files?.[0]) {
        const upload = new FormData();
        upload.set("action", "upload-attachment");
        upload.set("message_id", String(sent.message_id));
        upload.set("file", file.files[0]);
        await api("upload-attachment", "POST", upload);
      }
      body.value = "";
      if (file) file.value = "";
      if (internal) internal.checked = false;
      await loadMessages(activeId);
    } catch (error) {
      showError(error);
    } finally {
      delete form.dataset.sending;
      if (submit) { submit.disabled = false; submit.textContent = isStaff ? "ارسال پیام" : "ارسال پیام"; }
    }
  });
};

const clientRoot = document.querySelector("[data-client-messaging]");
if (clientRoot) renderConversationWorkspace(clientRoot, false);
const staffRoot = document.querySelector("[data-admin-messaging]");
if (staffRoot) renderConversationWorkspace(staffRoot, true);
