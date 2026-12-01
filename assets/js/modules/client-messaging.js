const root = document.querySelector("[data-client-messaging]");
if (root) {
  const csrf = root.dataset.csrf || "";
  const thread = root.querySelector(".chat-thread");
  const form = root.querySelector(".chat-send");
  const idInput = form?.querySelector('[name="conversation_id"]');
  const bodyInput = form?.querySelector('[name="body"]');
  const fileInput = form?.querySelector('[name="file"]');
  let activeConversation = null;
  const api = async (action, method = "GET", payload = null, query = {}) => {
    const url = new URL("?page=messaging-api", window.location.href);
    url.searchParams.set("action", action);
    Object.entries(query).forEach(([key, value]) => url.searchParams.set(key, String(value)));
    const isForm = payload instanceof FormData;
    const response = await fetch(url, {method,headers:{...(method==="POST"?{"X-CSRF-Token":csrf}:{}),...(!isForm&&method==="POST"?{"Content-Type":"application/json"}:{}),"Accept":"application/json"},body:method==="POST"?(isForm?payload:JSON.stringify(payload||{})):undefined,credentials:"same-origin"});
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
        article.append(heading,body,time);for(const attachment of message.attachments||[]){const link=document.createElement("a");link.href="?page=messaging-api&action=download-attachment&attachment_id="+encodeURIComponent(attachment.id);link.textContent=attachment.original_name||"دانلود پیوست";article.append(link);}thread.append(article);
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
    try{const sent=await api("send-message","POST",{action:"send-message",conversation_id:activeConversation,body:bodyInput.value.trim()});if(fileInput?.files?.[0]){const data=new FormData();data.set("action","upload-attachment");data.set("message_id",String(sent.message_id));data.set("file",fileInput.files[0]);await api("upload-attachment","POST",data);}bodyInput.value="";if(fileInput)fileInput.value="";await loadMessages(activeConversation);}
    catch(error){showError(error);}
  });
}

const staffRoot = document.querySelector("[data-admin-messaging]");
if (staffRoot) {
  const csrf=staffRoot.dataset.csrf||"",thread=staffRoot.querySelector(".chat-thread"),form=staffRoot.querySelector(".chat-send");
  const body=form.querySelector('[name="body"]'),conversationInput=form.querySelector('[name="conversation_id"]'),internal=form.querySelector('[name="is_internal"]'),file=form.querySelector('[name="file"]');
  let active=null;
  const request=async(action,method="GET",payload=null,query={})=>{
    const url=new URL("?page=messaging-api",window.location.href);url.searchParams.set("action",action);
    Object.entries(query).forEach(([k,v])=>url.searchParams.set(k,String(v)));
    const isForm=payload instanceof FormData;
    const response=await fetch(url,{method,credentials:"same-origin",headers:{...(method==="POST"?{"X-CSRF-Token":csrf}:{}),...(!isForm&&method==="POST"?{"Content-Type":"application/json"}:{})},body:method==="POST"?(isForm?payload:JSON.stringify(payload||{})):undefined});
    const data=await response.json();if(!response.ok)throw new Error(data.error||"درخواست انجام نشد.");return data;
  };
  const error=(e)=>{thread.replaceChildren();const p=document.createElement("p");p.setAttribute("role","alert");p.textContent=e.message;thread.append(p);};
  const load=async(id)=>{
    active=id;conversationInput.value=String(id);form.hidden=false;
    try{
      const data=await request("messages","GET",null,{conversation_id:id});thread.replaceChildren();
      for(const message of data.data||[]){
        const article=document.createElement("article"),title=document.createElement("strong"),text=document.createElement("p");
        title.textContent=(message.sender_name||"عضو تیم")+(Number(message.is_internal)===1?" · یادداشت داخلی":"");
        text.textContent=message.body||"";article.append(title,text);
        for(const attachment of message.attachments||[]){const link=document.createElement("a");link.href="?page=messaging-api&action=download-attachment&attachment_id="+encodeURIComponent(attachment.id);link.textContent=attachment.original_name||"دانلود پیوست";link.rel="noopener";article.append(link);}
        thread.append(article);
      }
      await request("mark-read","POST",{action:"mark-read",conversation_id:id});
    }catch(e){error(e);}
  };
  staffRoot.querySelectorAll("[data-open-conversation]").forEach(button=>button.addEventListener("click",()=>load(Number(button.dataset.openConversation))));
  form.addEventListener("submit",async event=>{
    event.preventDefault();if(!active)return;
    try{
      const sent=await request("send-message","POST",{action:"send-message",conversation_id:active,body:body.value.trim(),is_internal:internal.checked});
      if(file.files[0]){const fd=new FormData();fd.set("action","upload-attachment");fd.set("message_id",String(sent.message_id));fd.set("file",file.files[0]);await request("upload-attachment","POST",fd);}
      body.value="";internal.checked=false;file.value="";await load(active);
    }catch(e){error(e);}
  });
}
