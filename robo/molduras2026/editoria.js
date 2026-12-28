// Converte a editoria escrita pelo robô numa das 18 molduras (16 + Belo Horizonte e Região Metropolitana, 21/12/2026) do Canva (padrão 21/12/2026).
function editoria2026(ed, portal, ti){
  const L=['santa_luzia','belo_horizonte','regiao_metropolitana','brasil','comercio','economia','educacao','entretenimento','esporte','gastro','minas_gerais','mundo','na_estrada','policia','politica','publicidade','saude','urgente','luto'];
  const s=(ed||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().trim();
  const k=s.replace(/[^a-z]+/g,'_').replace(/^_|_$/g,'');
  // PADRÃO 28/12/2026 (Israel): morreu alguém = moldura de LUTO, sempre.
  const tt=(ti||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
  const MORTE=/\b(morre|morreu|morrem|morreram|falece|faleceu|falecem|faleceram|falecimento|obito|luto|velorio|velado|sepultad[oa]s?|sepultamento|enterro|enterrad[oa]s?)\b|\bmorte d[eoa]s?\b|\bmort[oa]s? (em|apos|no|na)\b|\bencontrad[oa] mort[oa]\b|\bsem vida\b/;
  if(MORTE.test(s)||MORTE.test(tt))return 'luto';
  if(L.includes(k))return k;
  const R=[['urgente',/urgente|plantao|ultima hora/],['policia',/polici|crime|pres[oa]|assalt|homicid|apreens|delegacia|pm\b|bombeir|tiro|furto|roubo/],
   ['politica',/politic|camara|vereador|prefeit|eleic|deputad|senad|governo|stf|congresso/],['saude',/saude|hospital|upa\b|sus\b|vacina|medic|dengue|clinica/],
   ['educacao',/educa|escola|ensino|aluno|universidade|enem|professor/],['esporte',/esporte|futebol|atletico|cruzeiro|galo|campeonato|jogo|copa/],
   ['economia',/economi|emprego|salario|imposto|inflac|dinheiro|pix|banco/],['comercio',/comerci|loja|empresa|negocio|natal da/],
   ['na_estrada',/estrada|rodovi|transit|transporte|onibus|metro|move\b|br-|br_|acidente|motorista|greve/],['gastro',/gastr|restaurante|comida|receita|bar\b/],
   ['entretenimento',/entreten|cultura|show|famos|tv\b|novela|cinema|musica|festa|evento|celebridade/],['mundo',/mundo|internacion|eua|estados unidos|guerra/],
   ['santa_luzia',/santa luzia|luziense/],
   ['belo_horizonte',/belo horizonte|\bbh\b|\bpbh\b|pampulha|savassi|barreiro|venda nova|anel rodoviario|mineirao|praca sete/],
   ['regiao_metropolitana',/regiao metropolitana|grande bh|\brmbh\b|contagem|betim|vespasiano|sabara|lagoa santa|ribeirao das neves|\bneves\b|ibirite|nova lima|sarzedo|pedro leopoldo|sao jose da lapa|confins|jaboticatubas|taquaracu|caete|brumadinho|esmeraldas|igarape|mateus leme|matozinhos|raposos|rio acima|juatuba|mario campos|nova uniao|capim branco|florestal|baldim|itaguara|rio manso|sao joaquim de bicas|itatiaiucu/],
   ['minas_gerais',/minas|\bmg\b/],
   ['brasil',/brasil|nacional/],['publicidade',/publi|patrocin|anuncio/]];
  for(const [key,re] of R) if(re.test(s)) return key;
  const t=(ti||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
  for(const [key,re] of R) if(re.test(t)) return key;
  if(portal==='luz'||portal==='luziense')return 'santa_luzia';
  if(portal==='politica')return 'politica'; if(portal==='comercio')return 'comercio';
  return 'brasil';
}
