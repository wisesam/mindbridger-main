<script>
/* MindBridger PDF text spacing v3: preserve characters; infer only spaces and
   lines using PDF.js text geometry, and optional verified glyph advances. */
(function (global) {
  'use strict';
  if (global.MBPDFText && global.MBPDFText.version === 3) return;
  const latinLast = /[\p{Script=Latin}\p{M}]$/u;
  const latinFirst = /^\p{Script=Latin}/u;
  const whitespace = /[\s\p{Z}]/u;
  const latinPair = (left,right) => latinLast.test(left) && latinFirst.test(right);
  function clean(value) {
    return String(value || '')
      .replace(/(\p{Script=Latin})\u200B(?=\p{Script=Latin})/gu, '$1 ')
      .replace(/[\u200B\uFEFF\u061C\u200E\u200F]/gu, '')
      .replace(/[\uFB50-\uFDFF\uFE70-\uFEFC]/gu, c => c.normalize('NFKC'));
  }
  function glyphGap(a,b) {
    if (!a || !b || (a.dir === 'rtl') !== (b.dir === 'rtl') || a.dir === 'ttb' || b.dir === 'ttb') return null;
    const t=a.transform, u=b.transform;
    if (!t || !u || !Number.isFinite(a.width) || a.width <= 0 || !Number.isFinite(b.width)) return null;
    const w1=Math.hypot(t[0],t[1]), w2=Math.hypot(u[0],u[1]);
    const h1=Math.hypot(t[2],t[3]), h2=Math.hypot(u[2],u[3]);
    if (!(w1>0 && w2>0 && h1>0 && h2>0)) return null;
    const x=t[0]/w1, y=t[1]/w1, dx=u[4]-t[4], dy=u[5]-t[5];
    if ((x*u[0]+y*u[1])/w2<0.98) return null;
    const advance=dx*x+dy*y, cross=Math.abs(dx*y-dy*x);
    // Superscripts/verse markers must not masquerade as a new text line.
    const lineBreak=cross>0.78*Math.max(h1,h2);
    if (cross>0.35*Math.max(h1,h2)) return {gap:null,lineBreak};
    const gap=(a.dir==='rtl' ? -advance-b.width : advance-a.width)/Math.min(w1,w2);
    return {gap:Number.isFinite(gap)&&gap>=-0.35?gap:null,lineBreak:false};
  }
  function* logicalRuns(items) {
    for (let i=0;i<items.length;i++) {
      const first=items[i], t=first.transform;
      const rtl=item=>item.dir==='rtl' && /\p{Script=Arabic}/u.test(item.str);
      let end=i;
      // Retain the previously deployed RTL correction for adjacent runs.
      if (rtl(first) && t && t[0]>0 && !t[1]) {
        while (!items[end].hasEOL && end+1<items.length) {
          const next=items[end+1],u=next.transform,prev=items[end];
          if (!rtl(next)||!u||u[0]<=0||u[1]||
              Math.abs(u[5]-t[5])>0.3*Math.abs(t[3])||
              !(u[4]>prev.transform[4])||
              u[4]-prev.transform[4]-prev.width>2*Math.abs(t[3])) break;
          end++;
        }
      }
      if (end===i) yield first;
      else {
        for (let k=end;k>=i;k--) yield {...items[k],hasEOL:k===i && items[end].hasEOL};
        i=end;
      }
    }
  }
  function toLines(items) {
    items=items.filter(item=>item && typeof item.str==='string');
    // Estimate the actual space width from explicitly emitted spaces. If
    // absent, use a conservative Latin gap threshold in horizontal font em.
    const explicitSpaces=items.filter(i=>/^ +$/.test(i.str)&&i.transform&&i.width>0)
      .map(i=>i.width/(i.str.length*Math.hypot(i.transform[0],i.transform[1])))
      .filter(n=>Number.isFinite(n)&&n>=0.10&&n<=0.7).sort((a,b)=>a-b);
    const median=explicitSpaces[Math.floor(explicitSpaces.length/2)];
    const latinThreshold=Number.isFinite(median)?Math.max(0.075,Math.min(0.13,median*0.45)):0.09;
    const lines=[];
    let current='',previous=null;
    function flush() {
      lines.push(current.normalize('NFC').trim());
      current=''; previous=null;
    }
    for (const item of logicalRuns(items)) {
      const part=clean(item.str);
      if (part) {
        const geometry=glyphGap(previous,item);
        if (current.trim() && geometry && geometry.lineBreak) flush();
        if (current && !/\s$/u.test(current) && !/^\s/u.test(part) &&
            !/^[،؛؟۔,.;:!?%)\]”、。！？：；，」』】）\p{M}]/u.test(part) &&
            !/[(\[“「『【（]$/u.test(current)) {
          const gap=geometry && geometry.gap;
          const korean=/\p{Script=Hangul}$/u.test(current)&&/^\p{Script=Hangul}/u.test(part);
          const latin=latinPair(current,part);
          const afterPunctuation=/[,;:!?]$/u.test(current) && latinFirst.test(part);
          const singleGlyphs=previous && Array.from(previous.str.trim()).length===1 && Array.from(part.trim()).length===1;
          const threshold=korean?0.17:afterPunctuation?0.06:latin?(singleGlyphs?Math.max(0.14,latinThreshold):latinThreshold):0.125;
          // Never guess a word boundary from item boundaries alone when
          // reliable same-line positions prove that the glyphs are adjacent.
          if (gap===null || gap>=threshold) current+=' ';
        }
        current+=part;
        previous=item;
      }
      if (item.hasEOL) flush();
    }
    if (current.trim()) flush();
    return lines;
  }

  function compact(text) {return text.replace(/[\s\p{Z}]/gu,'');}
  function suspiciousLatin(lines) {
    const text=lines.join(' ');
    const letters=(text.match(/\p{L}/gu)||[]).length;
    const latin=(text.match(/\p{Script=Latin}/gu)||[]).length;
    if (!letters || latin/letters<0.6 || text.length>100000) return false;
    const words=text.match(/\p{Script=Latin}{11,}/gu)||[];
    return words.some(word=>word.length>=16)||words.length>=2;
  }
  // PDF.js may still emit several words in ONE text item. In that case its
  // item.width cannot tell us their internal spacing. For suspicious Latin
  // pages, inspect the actual showText glyphs / TJ advance values. A negative
  // adjustment advances the next glyph; a sufficiently large extra advance
  // can encode a missing space. Explicit spaces from glyphs also count.
  //
  // Alignment is strict: if the operator character stream differs from the
  // selectable stream (e.g. RTL, font mapping, clipping), do nothing.
  function operatorSpaceHints(list,ops,lines) {
    if (!list || !ops || !Array.isArray(list.fnArray)||!Array.isArray(list.argsArray)) return lines;
    const codes=new Set([ops.showText,ops.showSpacedText].filter(Number.isInteger));
    if (!codes.size) return lines;
    let stream='',pendingSpace=false,extra=0;
    const hints=new Set(), inferred=new Set();
    for (let i=0;i<list.fnArray.length;i++) {
      if (!codes.has(list.fnArray[i])) continue;
      const glyphs=list.argsArray[i] && list.argsArray[i][0];
      if (!Array.isArray(glyphs)) continue;
      // TJ offsets cannot be carried between separate drawing commands.
      extra=0;
      for (const glyph of glyphs) {
        if (typeof glyph==='number') { if (Number.isFinite(glyph)) extra-=glyph; continue; }
        if (!glyph || typeof glyph.unicode!=='string') continue;
        const str=clean(glyph.unicode).normalize('NFC');
        for (const char of str) {
          if (whitespace.test(char)) {pendingSpace=true; extra=0; continue;}
          if (latinPair(stream.slice(-2),char)) {
            if (pendingSpace) hints.add(stream.length);
            else if (extra>=100) inferred.add(stream.length);
          }
          stream+=char;
          pendingSpace=false;extra=0;
        }
      }
    }
    // Uniform letter tracking sometimes resembles a word gap; ignore a
    // dense set of inferred gaps rather than turning every letter into a word.
    if (inferred.size <= Math.max(2, stream.length*0.35)) {
      for (const pos of inferred) hints.add(pos);
    }
    if (!hints.size || stream!==compact(lines.join(''))) return lines;
    let index=0;
    return lines.map(line=>{
      let out='';
      for (const char of line) {
        if (whitespace.test(char)) {out+=char;continue;}
        if (hints.has(index) && latinPair(out,char) && !/\s$/u.test(out)) out+=' ';
        out+=char;
        index+=char.length;
      }
      return out;
    });
  }
  async function extractLines(pdf,pageNumber,options={}) {
    const page=await pdf.getPage(pageNumber);
    // Older PDF.js v2 versions honor disableCombineTextItems; newer versions
    // may ignore it. The geometry/fallback still handles both.
    let content;
    try { content=await page.getTextContent({disableCombineTextItems:true,includeMarkedContent:false}); }
    catch (_) { content=await page.getTextContent(); }
    let lines=toLines(content.items||[]);
    if (options.operatorHints!==false && suspiciousLatin(lines) && typeof page.getOperatorList==='function') {
      const lib=options.pdfjs||global.pdfjsLib||global.PDFJS||global['pdfjs-dist/build/pdf'];
      if (lib && lib.OPS) {
        try { lines=operatorSpaceHints(await page.getOperatorList(),lib.OPS,lines); }
        catch (_) { /* Text remains readable even if glyph inspection fails. */ }
      }
    }
    return lines;
  }
  global.MBPDFText={version:3,extractLines,toLines,operatorSpaceHints};
})(window);
</script>
