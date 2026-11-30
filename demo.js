// Modo demonstração: imita a API usando o localStorage do navegador.
// Serve só enquanto o back-end não fica pronto.
let memoria = { quadras: [], reservas: [], proximoId: 1 };

function lerDados() {
  try {
    return JSON.parse(localStorage.getItem('arena-demo')) ?? memoria;
  } catch {
    return memoria;
  }
}

function salvarDados(db) {
  memoria = db;
  try {
    localStorage.setItem('arena-demo', JSON.stringify(db));
  } catch { /* sem armazenamento: fica só na memória */ }
}

async function requisitarDemo(caminho, metodo, corpo) {
  const db = structuredClone(lerDados());
  const url = new URL(caminho, 'http://demo');
  const [, nome, id] = url.pathname.split('/');
  const tabela = db[nome];
  const item = tabela.find((x) => x.id === Number(id));
  if (id && !item) throw new Error('Registro não encontrado.');

  const completo = (x) => (nome === 'reservas'
    ? { ...x, quadra: db.quadras.find((q) => q.id === x.quadraId) }
    : x);

  if (metodo === 'GET') {
    if (id) return completo(item);
    const de = url.searchParams.get('de');
    const ate = url.searchParams.get('ate');
    return tabela
      .filter((x) => !de || (new Date(x.inicio) < new Date(ate) && new Date(x.fim) > new Date(de)))
      .map(completo);
  }

  if (metodo === 'DELETE') {
    if (nome === 'quadras' && db.reservas.some((r) => r.quadraId === item.id)) {
      throw new Error('A quadra possui reservas e não pode ser excluída.');
    }
    tabela.splice(tabela.indexOf(item), 1);
    salvarDados(db);
    return null;
  }

  const novo = { ...item, ...corpo };
  const conflito = nome === 'reservas' && db.reservas.some((r) => r.id !== novo.id
    && r.quadraId === novo.quadraId
    && new Date(novo.inicio) < new Date(r.fim)
    && new Date(novo.fim) > new Date(r.inicio));
  if (conflito) throw new Error('Já existe uma reserva nesse horário para esta quadra.');

  if (item) Object.assign(item, novo);
  else tabela.push({ ...novo, id: db.proximoId++ });
  salvarDados(db);
  return novo;
}
