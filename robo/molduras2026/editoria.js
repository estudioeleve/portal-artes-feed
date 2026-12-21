// Converte a editoria escrita pelo robô numa das 16 molduras do Canva (padrão 21/12/2026).
function editoria2026(ed, portal, ti){
  const L=['santa_luzia','brasil','comercio','economia','educacao','entretenimento','esporte','gastro','minas_gerais','mundo','na_estrada','policia','politica','publicidade','saude','urgente'];
  const s=(ed||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().trim();
  const k=s.replace(/[^a-z]+/g,'_').replace(/^_|_$/g,'');
  if(L.includes(k))return k;
  const R=[['urgente',/urgente|plantao|ultima hora/],['policia',/polici|crime|pres[oa]|assalt|homicid|apreens|delegacia|pm\b|bombeir|tiro|furto|roubo/],
   ['politica',/politic|camara|vereador|prefeit|eleic|deputad|senad|governo|stf|congresso/],['saude',/saude|hospital|upa\b|sus\b|vacina|medic|dengue|clinica/],
   ['educacao',/educa|escola|ensino|aluno|universidade|enem|professor/],['esporte',/esporte|futebol|atletico|cruzeiro|galo|campeonato|jogo|copa/],
   ['economia',/economi|emprego|salario|imposto|inflac|dinheiro|pix|banco/],['comercio',/comerci|loja|empresa|negocio|natal da/],
   ['na_estrada',/estrada|rodovi|transit|transporte|onibus|metro|move\b|br-|br_|acidente|motorista|greve/],['gastro',/gastr|restaurante|comida|receita|bar\b/],
   ['entretenimento',/entreten|cultura|show|famos|tv\b|novela|cinema|musica|festa|evento|celebridade/],['mundo',/mundo|internacion|eua|estados unidos|guerra/],
   ['minas_gerais',/minas|\bmg\b|belo horizonte|\bbh\b|vespasiano|contagem|betim|sabara|lagoa santa/],['santa_luzia',/santa luzia|luziense/],
   ['brasil',/brasil|nacional/],['publicidade',/publi|patrocin|anuncio/]];
  for(const [key,re] of R) if(re.test(s)) return key;
  const t=(ti||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
  for(const [key,re] of R) if(re.test(t)) return key;
  if(portal==='luz'||portal==='luziense')return 'santa_luzia';
  if(portal==='politica')return 'politica'; if(portal==='comercio')return 'comercio';
  return 'brasil';
}
