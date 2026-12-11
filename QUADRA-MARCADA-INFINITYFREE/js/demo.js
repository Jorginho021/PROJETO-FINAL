/*
  MODO DEMONSTRAÇÃO
  Simula uma API e salva os dados no localStorage do navegador.
  Os dados permanecem no mesmo navegador até serem apagados.
*/
const CHAVE_ARMAZENAMENTO = "quadra-marcada-dados-v1";
const memoriaInicial = { quadras: [], reservas: [], proximoId: 1 };

function lerDados() {
  try {
    const salvo = localStorage.getItem(CHAVE_ARMAZENAMENTO);
    return salvo ? { ...memoriaInicial, ...JSON.parse(salvo) } : structuredClone(memoriaInicial);
  } catch {
    return structuredClone(memoriaInicial);
  }
}

function salvarDados(db) {
  localStorage.setItem(CHAVE_ARMAZENAMENTO, JSON.stringify(db));
}

async function requisitarDemo(caminho, metodo = "GET", corpo) {
  const db = structuredClone(lerDados());
  const url = new URL(caminho, "http://demo.local");
  const partes = url.pathname.split("/").filter(Boolean);
  const nome = partes[0];
  const id = partes[1] ? Number(partes[1]) : null;

  if (!["quadras", "reservas"].includes(nome)) throw new Error("Recurso não encontrado.");
  const tabela = db[nome];
  const item = id ? tabela.find(registro => registro.id === id) : null;
  if (id && !item) throw new Error("Registro não encontrado.");

  const completarReserva = reserva => ({
    ...reserva,
    quadra: db.quadras.find(q => q.id === reserva.quadraId) || null
  });

  if (metodo === "GET") {
    if (id) return nome === "reservas" ? completarReserva(item) : item;
    if (nome === "reservas") {
      const de = url.searchParams.get("de");
      const ate = url.searchParams.get("ate");
      return tabela
        .filter(r => !de || (new Date(r.inicio) < new Date(ate) && new Date(r.fim) > new Date(de)))
        .map(completarReserva);
    }
    return tabela;
  }

  if (metodo === "DELETE") {
    if (nome === "quadras" && db.reservas.some(r => r.quadraId === id)) {
      throw new Error("Esta quadra possui reservas. Exclua ou remaneje as reservas antes.");
    }
    tabela.splice(tabela.findIndex(registro => registro.id === id), 1);
    salvarDados(db);
    return null;
  }

  if (!corpo || typeof corpo !== "object") throw new Error("Dados inválidos.");
  const novo = { ...(item || {}), ...corpo };

  if (nome === "quadras") {
    const nomeRepetido = db.quadras.some(q => q.id !== id && q.nome.toLowerCase() === String(novo.nome).toLowerCase());
    if (nomeRepetido) throw new Error("Já existe uma quadra com esse nome.");
  }

  if (nome === "reservas") {
    const quadra = db.quadras.find(q => q.id === Number(novo.quadraId));
    if (!quadra || !quadra.ativa) throw new Error("Selecione uma quadra cadastrada e disponível.");
    const inicio = new Date(novo.inicio);
    const fim = new Date(novo.fim);
    if (Number.isNaN(inicio.getTime()) || Number.isNaN(fim.getTime()) || fim <= inicio) {
      throw new Error("O horário final deve ser posterior ao horário inicial.");
    }
    const conflito = db.reservas.some(r =>
      r.id !== id &&
      r.quadraId === Number(novo.quadraId) &&
      inicio < new Date(r.fim) &&
      fim > new Date(r.inicio)
    );
    if (conflito) throw new Error("Já existe uma reserva nesse horário para esta quadra.");
  }

  if (item) Object.assign(item, novo);
  else {
    novo.id = db.proximoId++;
    tabela.push(novo);
  }
  salvarDados(db);
  return nome === "reservas" ? completarReserva(novo) : novo;
}
