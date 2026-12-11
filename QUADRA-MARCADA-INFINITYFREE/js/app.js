/*
  APLICAÇÃO PRINCIPAL
  Controla formulários, navegação, listagens, edição e exclusão.
*/
const $ = seletor => document.querySelector(seletor);
const formReserva = $("#form-reserva");
const formQuadra = $("#form-quadra");

let reservaEditando = null;
let quadraEditando = null;
let pedidoAgenda = 0;

function avisar(texto, tipo = "ok") {
  const aviso = $("#aviso");
  aviso.textContent = texto;
  aviso.className = `aviso ${tipo}`;
  aviso.hidden = !texto;
}

async function executar(acao) {
  avisar("");
  try {
    await acao();
  } catch (erro) {
    avisar(erro.message || "Ocorreu um erro inesperado.", "erro");
  }
}

function elemento(tag, texto = "", classe = "") {
  const el = document.createElement(tag);
  el.textContent = texto;
  if (classe) el.className = classe;
  return el;
}

function botao(texto, classe, aoClicar) {
  const b = elemento("button", texto, classe);
  b.type = "button";
  b.addEventListener("click", () => executar(aoClicar));
  return b;
}

function cartao(titulo, detalhe, aoEditar, aoExcluir) {
  const item = elemento("article", "", "cartao item");
  const info = elemento("div");
  info.append(elemento("strong", titulo), elemento("p", detalhe));
  const acoes = elemento("div", "", "acoes");
  acoes.append(
    botao("Editar", "secundario", aoEditar),
    botao("Excluir", "perigo", aoExcluir)
  );
  item.append(info, acoes);
  return item;
}

const doisDigitos = n => String(n).padStart(2, "0");
const paraData = data => `${data.getFullYear()}-${doisDigitos(data.getMonth() + 1)}-${doisDigitos(data.getDate())}`;
const paraHora = data => `${doisDigitos(data.getHours())}:${doisDigitos(data.getMinutes())}`;
const paraCampo = valor => {
  const data = new Date(valor);
  return `${paraData(data)}T${paraHora(data)}`;
};
const dinheiro = valor => Number(valor).toLocaleString("pt-BR", { style: "currency", currency: "BRL" });

function intervaloAgenda() {
  const valor = $("#data").value;
  const [ano, mes, dia] = valor.split("-").map(Number);
  const inicio = new Date(ano, mes - 1, dia);
  const semanal = $("#periodo").value === "semana";
  if (semanal) inicio.setDate(inicio.getDate() - ((inicio.getDay() + 6) % 7));
  const fim = new Date(inicio);
  fim.setDate(fim.getDate() + (semanal ? 7 : 1));
  return [inicio, fim];
}

// -------------------- QUADRAS --------------------
async function carregarQuadras() {
  const quadras = await quadrasApi.listar();
  const select = formReserva.elements.quadraId;
  const selecionada = select.value;
  const disponiveis = quadras.some(q => q.ativa);
  select.replaceChildren(new Option(
    disponiveis
      ? "Selecione uma quadra..."
      : "Nenhuma quadra disponível. Cadastre ou ative uma quadra.",
    ""
  ));
  quadras.forEach(q => {
    const opcao = new Option(q.ativa ? q.nome : `${q.nome} (indisponível)`, q.id);
    opcao.disabled = !q.ativa;
    select.add(opcao);
  });
  select.value = selecionada;

  const lista = $("#lista-quadras");
  lista.replaceChildren();
  quadras.forEach(q => {
    lista.append(cartao(
      q.nome,
      `${q.tipo.toUpperCase()} · ${dinheiro(q.precoHora)}/hora · ${q.ativa ? "Disponível" : "Indisponível"}`,
      () => editarQuadra(q.id),
      async () => {
        if (!confirm(`Deseja realmente excluir a quadra "${q.nome}"?`)) return;
        await quadrasApi.excluir(q.id);
        limparQuadra();
        await carregarQuadras();
        avisar("Quadra excluída.");
      }
    ));
  });
  if (!quadras.length) lista.append(elemento("p", "Nenhuma quadra cadastrada. Cadastre a primeira ao lado.", "vazio"));
}

async function editarQuadra(id) {
  const q = await quadrasApi.buscar(id);
  quadraEditando = q.id;
  formQuadra.elements.nome.value = q.nome;
  formQuadra.elements.tipo.value = q.tipo;
  formQuadra.elements.precoHora.value = Number(q.precoHora);
  formQuadra.elements.ativa.checked = q.ativa;
  $("#titulo-quadra").textContent = "Editar quadra";
  formQuadra.scrollIntoView({ behavior: "smooth", block: "start" });
}

function limparQuadra() {
  quadraEditando = null;
  formQuadra.reset();
  $("#titulo-quadra").textContent = "Nova quadra";
}

// -------------------- RESERVAS / AGENDA --------------------
async function carregarAgenda() {
  if (!$("#data").value) return;
  const pedidoAtual = ++pedidoAgenda;
  const [de, ate] = intervaloAgenda();
  const filtro = "?" + new URLSearchParams({ de: de.toISOString(), ate: ate.toISOString() });
  const reservas = await reservasApi.listar(filtro);
  if (pedidoAtual !== pedidoAgenda) return;

  const lista = $("#lista-reservas");
  lista.replaceChildren();
  reservas.sort((a, b) => new Date(a.inicio) - new Date(b.inicio));

  let diaAtual = "";
  reservas.forEach(r => {
    const inicio = new Date(r.inicio);
    const dia = inicio.toLocaleDateString("pt-BR", { weekday: "long", day: "2-digit", month: "2-digit" });
    if (dia !== diaAtual) {
      diaAtual = dia;
      lista.append(elemento("h3", dia));
    }
    lista.append(cartao(
      `${paraHora(inicio)} – ${paraHora(new Date(r.fim))} · ${r.quadra?.nome || `Quadra ${r.quadraId}`}`,
      `${r.nomeCliente} · ${r.telefone}`,
      () => editarReserva(r.id),
      async () => {
        if (!confirm(`Deseja excluir a reserva de ${r.nomeCliente}?`)) return;
        await reservasApi.excluir(r.id);
        limparReserva();
        await carregarAgenda();
        avisar("Reserva excluída.");
      }
    ));
  });
  if (!reservas.length) lista.append(elemento("p", "Nenhuma reserva encontrada neste período.", "vazio"));
}

async function editarReserva(id) {
  const r = await reservasApi.buscar(id);
  reservaEditando = r.id;
  formReserva.elements.quadraId.value = r.quadraId;
  formReserva.elements.nomeCliente.value = r.nomeCliente;
  formReserva.elements.telefone.value = r.telefone;
  formReserva.elements.inicio.value = paraCampo(r.inicio);
  formReserva.elements.fim.value = paraCampo(r.fim);
  $("#titulo-reserva").textContent = "Editar reserva";
  formReserva.scrollIntoView({ behavior: "smooth", block: "start" });
}

function limparReserva() {
  reservaEditando = null;
  formReserva.reset();
  $("#titulo-reserva").textContent = "Nova reserva";
}

// -------------------- ENVIO DOS FORMULÁRIOS --------------------
function aoEnviar(form, acao) {
  form.addEventListener("submit", async evento => {
    evento.preventDefault();
    if (!form.reportValidity()) return;
    const enviar = form.querySelector('[type="submit"]');
    enviar.disabled = true;
    try {
      await executar(acao);
    } finally {
      enviar.disabled = false;
    }
  });
}

aoEnviar(formQuadra, async () => {
  const dados = {
    nome: formQuadra.elements.nome.value.trim(),
    tipo: formQuadra.elements.tipo.value,
    precoHora: Number(formQuadra.elements.precoHora.value),
    ativa: formQuadra.elements.ativa.checked
  };
  if (dados.nome.length < 3) throw new Error("O nome da quadra deve ter pelo menos 3 caracteres.");
  if (!Number.isFinite(dados.precoHora) || dados.precoHora <= 0) throw new Error("Informe um preço por hora maior que zero.");

  if (quadraEditando) await quadrasApi.alterar(quadraEditando, dados);
  else await quadrasApi.criar(dados);

  limparQuadra();
  await carregarQuadras();
  await carregarAgenda();
  avisar("Quadra salva com sucesso.");
});

aoEnviar(formReserva, async () => {
  const inicio = new Date(formReserva.elements.inicio.value);
  const fim = new Date(formReserva.elements.fim.value);
  if (!formReserva.elements.quadraId.value) throw new Error("Selecione uma quadra.");
  if (Number.isNaN(inicio.getTime()) || Number.isNaN(fim.getTime())) throw new Error("Informe datas e horários válidos.");
  if (fim <= inicio) throw new Error("O horário de término deve ser posterior ao início.");

  const dados = {
    quadraId: Number(formReserva.elements.quadraId.value),
    nomeCliente: formReserva.elements.nomeCliente.value.trim(),
    telefone: formReserva.elements.telefone.value.trim(),
    inicio: inicio.toISOString(),
    fim: fim.toISOString()
  };
  if (dados.nomeCliente.length < 3) throw new Error("O nome do cliente deve ter pelo menos 3 caracteres.");
  if (dados.telefone.replace(/\D/g, "").length < 8) throw new Error("Informe um telefone válido.");

  if (reservaEditando) await reservasApi.alterar(reservaEditando, dados);
  else await reservasApi.criar(dados);

  limparReserva();
  $("#data").value = paraData(inicio);
  await carregarAgenda();
  avisar("Reserva salva com sucesso.");
});

// -------------------- NAVEGAÇÃO E INICIALIZAÇÃO --------------------
formQuadra.querySelector('[data-cancelar="quadra"]').addEventListener("click", limparQuadra);
formReserva.querySelector('[data-cancelar="reserva"]').addEventListener("click", limparReserva);
$("#data").addEventListener("change", () => executar(carregarAgenda));
$("#periodo").addEventListener("change", () => executar(carregarAgenda));
$("#atualizar-agenda").addEventListener("click", () => executar(carregarAgenda));

document.querySelectorAll("[data-tela]").forEach(botaoTela => {
  botaoTela.addEventListener("click", () => {
    avisar("");
    document.querySelectorAll("[data-tela]").forEach(b => {
      b.classList.toggle("ativo", b === botaoTela);
      if (b === botaoTela) b.setAttribute("aria-current", "page");
      else b.removeAttribute("aria-current");
    });
    $("#tela-agenda").hidden = botaoTela.dataset.tela !== "agenda";
    $("#tela-quadras").hidden = botaoTela.dataset.tela !== "quadras";
  });
});

$("#data").value = paraData(new Date());
$("#modo-demo").hidden = Boolean(API_URL);

executar(async () => {
  await carregarQuadras();
  await carregarAgenda();
});
