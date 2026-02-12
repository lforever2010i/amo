const CI_URL = "https://cdn.jsdelivr.net/npm/chinese-xinhua@latest/data/ci.json";
const IDIOM_URL = "https://cdn.jsdelivr.net/npm/chinese-xinhua@latest/data/idiom.json";

const input = document.getElementById("hanziInput");
const generateBtn = document.getElementById("generateBtn");
const downloadPdfBtn = document.getElementById("downloadPdfBtn");
const printBtn = document.getElementById("printBtn");
const wordList = document.getElementById("wordList");
const idiomList = document.getElementById("idiomList");
const statusEl = document.getElementById("status");
const resultEl = document.getElementById("result");
const metaEl = document.getElementById("meta");

let wordsData = [];
let idiomData = [];
let latestChar = "";

function isChineseChar(char) {
  return /^[\u4e00-\u9fff]$/.test(char);
}

function getTonePinyin(char) {
  return window.pinyinPro.pinyin(char, { toneType: "symbol" });
}

function renderWithPinyin(text) {
  return [...text]
    .map((char) => {
      const py = getTonePinyin(char);
      return `<ruby>${char}<rt>${py}</rt></ruby>`;
    })
    .join("");
}

function randomPick(items, count) {
  const list = [...items];
  for (let i = list.length - 1; i > 0; i -= 1) {
    const j = Math.floor(Math.random() * (i + 1));
    [list[i], list[j]] = [list[j], list[i]];
  }
  return list.slice(0, count);
}

function fillList(element, values) {
  element.innerHTML = "";
  values.forEach((value) => {
    const li = document.createElement("li");
    li.innerHTML = renderWithPinyin(value);
    element.appendChild(li);
  });
}

async function loadData() {
  statusEl.textContent = "正在加载中国词语与成语字典库...";
  const [ciResp, idiomResp] = await Promise.all([fetch(CI_URL), fetch(IDIOM_URL)]);
  wordsData = await ciResp.json();
  idiomData = await idiomResp.json();
  statusEl.textContent = `词库加载成功：${wordsData.length} 条词语，${idiomData.length} 条成语。`;
}

function generate() {
  const char = input.value.trim();
  if (!isChineseChar(char)) {
    statusEl.textContent = "请输入 1 个汉字。";
    return;
  }

  const words = wordsData
    .map((item) => item.ci)
    .filter((ci) => ci.includes(char) && ci.length >= 2);
  const idioms = idiomData
    .map((item) => item.word)
    .filter((word) => word.includes(char) && word.length >= 4);

  if (words.length < 10 || idioms.length < 5) {
    statusEl.textContent = "该汉字可匹配词条不足，请换一个常用汉字试试。";
    return;
  }

  const pickedWords = randomPick([...new Set(words)], 10);
  const pickedIdioms = randomPick([...new Set(idioms)], 5);

  fillList(wordList, pickedWords);
  fillList(idiomList, pickedIdioms);

  latestChar = char;
  metaEl.textContent = `汉字：${char}（${getTonePinyin(char)}）`;
  resultEl.classList.remove("hidden");
  statusEl.textContent = "生成完成。可直接打印或下载 PDF。";
  downloadPdfBtn.disabled = false;
  printBtn.disabled = false;
}

async function downloadPDF() {
  if (!latestChar) return;
  const canvas = await html2canvas(resultEl, { scale: 2, backgroundColor: "#ffffff" });
  const imgData = canvas.toDataURL("image/png");

  const { jsPDF } = window.jspdf;
  const pdf = new jsPDF("p", "mm", "a4");
  const pageWidth = pdf.internal.pageSize.getWidth();
  const pageHeight = pdf.internal.pageSize.getHeight();
  const ratio = Math.min(pageWidth / canvas.width, pageHeight / canvas.height);
  const imgWidth = canvas.width * ratio;
  const imgHeight = canvas.height * ratio;

  pdf.addImage(imgData, "PNG", (pageWidth - imgWidth) / 2, 10, imgWidth, imgHeight);
  pdf.save(`汉字-${latestChar}-词语成语练习.pdf`);
}

generateBtn.addEventListener("click", generate);
input.addEventListener("keydown", (event) => {
  if (event.key === "Enter") generate();
});

printBtn.addEventListener("click", () => window.print());
downloadPdfBtn.addEventListener("click", downloadPDF);

loadData().catch((error) => {
  console.error(error);
  statusEl.textContent = "词库加载失败，请检查网络后刷新重试。";
});
