const root = document.querySelector("[data-client-messaging]");
if (root) {
  const csrf = root.dataset.csrf || "";
  const thread = root.querySelector(".chat-thread");
  const form = root.querySelector(".chat-send");
  const idInput = form?.querySelector('[name="conversation_id"]');
  const bodyInput = form?.querySelector('[name="body"]');
  let activeConversation = null;
  const api = async (action, method = "GET", payload = null, query = {}) => {
    const url = new URL("?page=messaging-api", window.location.href);
    url.searchParams.set("action", action);
    Object.entries(query).forEach(([key, value]) => url.searchParams.set(key, String(value)));
    const response = await fetch(url, {method,headers:{...(method==="POST"?{"Content-Type":"application/json","X-CSRF-Token":csrf}:{}),"Accept":"application/json"},body:method==="POST"?JSON.stringify(payload||{}):undefined,credentials:"same-origin"});
    const data = await response.json();
    if (!response.ok) throw new Error(data.error || "درخواست انجام نشد.");
    return data;
  };
  const showError = (error) => { thread.replaceChildren(); const p=document.createElement("p");p.setAttribute("role","alert");p.textContent=error.message;thread.append(p); };
  const loadMessages = async (conversationId) => {
    activeConversation=conversationId;idInput.value=String(conversationId);form.hidden=false;
    try {
      const data=await api("messages","GET",null,{conversation_id:conversationId});
      thread.replaceChildren();
      for(const message of data.data||[]){
        const article=document.createElement("article"),heading=document.createElement("strong"),body=document.createElement("p"),time=document.createElement("small");
        heading.textContent=message.sender_name||"عضو گفتگو";body.textContent=message.body||"پیوست";time.textContent=message.sent_at||"";
        article.append(heading,body,time);thread.append(article);
      }
      await api("mark-read","POST",{action:"mark-read",conversation_id:conversationId});
    } catch(error){showError(error);}
  };
  root.querySelectorAll("[data-open-project]").forEach(button=>button.addEventListener("click",async()=>{
    try{const data=await api("create-conversation","POST",{action:"create-conversation",project_id:Number(button.dataset.openProject)});await loadMessages(data.conversation_id);}
    catch(error){showError(error);}
  }));
  form?.addEventListener("submit",async event=>{
    event.preventDefault();if(!activeConversation||!bodyInput.value.trim())return;
    try{await api("send-message","POST",{action:"send-message",conversation_id:activeConversation,body:bodyInput.value.trim()});bodyInput.value="";await loadMessages(activeConversation);}
    catch(error){showError(error);}
  });
}
