/*!
 * Super simple WYSIWYG editor v0.10.1
 * https://summernote.org
 *
 * Copyright 2013- Hackerwins and contributors
 * Summernote may be freely distributed under the MIT license.
 *
 * Date: 2026-12-27T09:18Z
 */
(function(global, factory) {
  typeof exports === "object" && typeof module !== "undefined" ? factory(require("jquery")) : typeof define === "function" && define.amd ? define(["jquery"], factory) : (global = typeof globalThis !== "undefined" ? globalThis : global || self, factory(global.jQuery));
})(this, (function($) {
  "use strict";var __defProp = Object.defineProperty;
var __defProps = Object.defineProperties;
var __getOwnPropDescs = Object.getOwnPropertyDescriptors;
var __getOwnPropSymbols = Object.getOwnPropertySymbols;
var __hasOwnProp = Object.prototype.hasOwnProperty;
var __propIsEnum = Object.prototype.propertyIsEnumerable;
var __defNormalProp = (obj, key, value) => key in obj ? __defProp(obj, key, { enumerable: true, configurable: true, writable: true, value }) : obj[key] = value;
var __spreadValues = (a, b) => {
  for (var prop in b || (b = {}))
    if (__hasOwnProp.call(b, prop))
      __defNormalProp(a, prop, b[prop]);
  if (__getOwnPropSymbols)
    for (var prop of __getOwnPropSymbols(b)) {
      if (__propIsEnum.call(b, prop))
        __defNormalProp(a, prop, b[prop]);
    }
  return a;
};
var __spreadProps = (a, b) => __defProps(a, __getOwnPropDescs(b));

  const _interopDefault = (e) => e && e.__esModule ? e : { default: e };
  const $__default = /* @__PURE__ */ _interopDefault($);
  const version = "0.10.1";
  $__default.default.summernote = $__default.default.summernote || {
    lang: {}
  };
  $__default.default.extend(true, $__default.default.summernote.lang, {
    "en-US": {
      font: {
        bold: "Bold",
        italic: "Italic",
        underline: "Underline",
        clear: "Remove Font Style",
        height: "Line Height",
        name: "Font Family",
        strikethrough: "Strikethrough",
        subscript: "Subscript",
        superscript: "Superscript",
        size: "Font Size",
        sizeunit: "Font Size Unit"
      },
      image: {
        image: "Picture",
        insert: "Insert Image",
        resizeFull: "Resize full",
        resizeHalf: "Resize half",
        resizeQuarter: "Resize quarter",
        resizeNone: "Original size",
        floatLeft: "Float Left",
        floatRight: "Float Right",
        floatNone: "Remove float",
        shapeRounded: "Shape: Rounded",
        shapeCircle: "Shape: Circle",
        shapeThumbnail: "Shape: Thumbnail",
        shapeNone: "Shape: None",
        dragImageHere: "Drag image or text here",
        dropImage: "Drop image or Text",
        selectFromFiles: "Select from files",
        maximumFileSize: "Maximum file size",
        maximumFileSizeError: "Maximum file size exceeded.",
        url: "Image URL",
        remove: "Remove Image",
        original: "Original"
      },
      video: {
        video: "Video",
        videoLink: "Video Link",
        insert: "Insert Video",
        url: "Video URL",
        providers: "(YouTube, Google Drive, Vimeo, Vine, Instagram, DailyMotion, Youku, Peertube)"
      },
      link: {
        link: "Link",
        insert: "Insert Link",
        unlink: "Unlink",
        edit: "Edit",
        textToDisplay: "Text to display",
        url: "To what URL should this link go?",
        openInNewWindow: "Open in new window"
      },
      table: {
        table: "Table",
        addRowAbove: "Add row above",
        addRowBelow: "Add row below",
        addColLeft: "Add column left",
        addColRight: "Add column right",
        delRow: "Delete row",
        delCol: "Delete column",
        delTable: "Delete table",
        mergeCells: "Merge cells",
        splitCell: "Split cell"
      },
      hr: {
        insert: "Insert Horizontal Rule"
      },
      style: {
        style: "Style",
        p: "Normal",
        blockquote: "Quote",
        pre: "Code",
        h1: "Header 1",
        h2: "Header 2",
        h3: "Header 3",
        h4: "Header 4",
        h5: "Header 5",
        h6: "Header 6"
      },
      lists: {
        unordered: "Unordered list",
        ordered: "Ordered list"
      },
      options: {
        help: "Help",
        fullscreen: "Full Screen",
        codeview: "Code View",
        editor: "Rich Text Editor"
      },
      paragraph: {
        paragraph: "Paragraph",
        outdent: "Outdent",
        indent: "Indent",
        left: "Align left",
        center: "Align center",
        right: "Align right",
        justify: "Justify full"
      },
      color: {
        recent: "Recent Color",
        more: "More Color",
        background: "Background Color",
        foreground: "Text Color",
        transparent: "Transparent",
        setTransparent: "Set transparent",
        reset: "Reset",
        resetToDefault: "Reset to default",
        cpSelect: "Select"
      },
      shortcut: {
        shortcuts: "Keyboard shortcuts",
        close: "Close",
        textFormatting: "Text formatting",
        action: "Action",
        paragraphFormatting: "Paragraph formatting",
        documentStyle: "Document Style",
        extraKeys: "Extra keys"
      },
      help: {
        "escape": "Escape",
        "insertParagraph": "Insert Paragraph",
        "undo": "Undo the last command",
        "redo": "Redo the last command",
        "tab": "Tab",
        "untab": "Untab",
        "bold": "Set a bold style",
        "italic": "Set a italic style",
        "underline": "Set a underline style",
        "strikethrough": "Set a strikethrough style",
        "removeFormat": "Clean a style",
        "justifyLeft": "Set left align",
        "justifyCenter": "Set center align",
        "justifyRight": "Set right align",
        "justifyFull": "Set full align",
        "insertUnorderedList": "Toggle unordered list",
        "insertOrderedList": "Toggle ordered list",
        "outdent": "Outdent on current paragraph",
        "indent": "Indent on current paragraph",
        "formatPara": "Change current block's format as a paragraph(P tag)",
        "formatH1": "Change current block's format as H1",
        "formatH2": "Change current block's format as H2",
        "formatH3": "Change current block's format as H3",
        "formatH4": "Change current block's format as H4",
        "formatH5": "Change current block's format as H5",
        "formatH6": "Change current block's format as H6",
        "insertHorizontalRule": "Insert horizontal rule",
        "linkDialog.show": "Show Link Dialog"
      },
      history: {
        undo: "Undo",
        redo: "Redo"
      },
      specialChar: {
        specialChar: "SPECIAL CHARACTERS",
        select: "Select Special characters"
      },
      output: {
        noSelection: "No Selection Made!"
      }
    }
  });
  const genericFontFamilies = ["sans-serif", "serif", "monospace", "cursive", "fantasy"];
  function validFontName(fontName) {
    return $__default.default.inArray(fontName.toLowerCase(), genericFontFamilies) === -1 ? `'${fontName}'` : fontName;
  }
  function createIsFontInstalledFunc() {
    const testText = "mw";
    const fontSize = "20px";
    const canvasWidth = 40;
    const canvasHeight = 20;
    var canvas = document.createElement("canvas");
    var context = canvas.getContext("2d", { willReadFrequently: true });
    canvas.width = canvasWidth;
    canvas.height = canvasHeight;
    context.textAlign = "center";
    context.fillStyle = "black";
    context.textBaseline = "middle";
    function getPxInfo(font, testFontName) {
      context.clearRect(0, 0, canvasWidth, canvasHeight);
      context.font = fontSize + " " + validFontName(font) + ', "' + testFontName + '"';
      context.fillText(testText, canvasWidth / 2, canvasHeight / 2);
      var pxInfo = context.getImageData(0, 0, canvasWidth, canvasHeight).data;
      return pxInfo.join("");
    }
    return (fontName) => {
      const testFontName = fontName === "Comic Sans MS" ? "Courier New" : "Comic Sans MS";
      let testInfo = getPxInfo(testFontName, testFontName);
      let fontInfo = getPxInfo(fontName, testFontName);
      return testInfo !== fontInfo;
    };
  }
  const userAgent = navigator.userAgent;
  const isMSIE = /MSIE|Trident/i.test(userAgent);
  let browserVersion;
  if (isMSIE) {
    let matches = /MSIE (\d+[.]\d+)/.exec(userAgent);
    if (matches) {
      browserVersion = parseFloat(matches[1]);
    }
    matches = /Trident\/.*rv:([0-9]{1,}[.0-9]{0,})/.exec(userAgent);
    if (matches) {
      browserVersion = parseFloat(matches[1]);
    }
  }
  const isEdge = /Edge\/\d+/.test(userAgent);
  const isSupportTouch = "ontouchstart" in window || navigator.MaxTouchPoints > 0 || navigator.msMaxTouchPoints > 0;
  const inputEventName = isMSIE ? "DOMCharacterDataModified DOMSubtreeModified DOMNodeInserted" : "input";
  const env = {
    isMac: navigator.appVersion.indexOf("Mac") > -1,
    isMSIE,
    isEdge,
    isFF: !isEdge && /firefox/i.test(userAgent),
    isPhantom: /PhantomJS/i.test(userAgent),
    isWebkit: !isEdge && /webkit/i.test(userAgent),
    isChrome: !isEdge && /chrome/i.test(userAgent),
    isSafari: !isEdge && /safari/i.test(userAgent) && !/chrome/i.test(userAgent),
    browserVersion,
    isSupportTouch,
    isFontInstalled: createIsFontInstalledFunc(),
    isW3CRangeSupport: !!document.createRange,
    inputEventName,
    genericFontFamilies,
    validFontName
  };
  function eq(itemA) {
    return function(itemB) {
      return itemA === itemB;
    };
  }
  function eq2(itemA, itemB) {
    return itemA === itemB;
  }
  function peq2(propName) {
    return function(itemA, itemB) {
      return itemA[propName] === itemB[propName];
    };
  }
  function ok() {
    return true;
  }
  function fail() {
    return false;
  }
  function not(f) {
    return function() {
      return !f.apply(f, arguments);
    };
  }
  function and(fA, fB) {
    return function(item) {
      return fA(item) && fB(item);
    };
  }
  function self2(a) {
    return a;
  }
  function invoke(obj, method) {
    return function() {
      return obj[method].apply(obj, arguments);
    };
  }
  let idCounter = 0;
  function resetUniqueId() {
    idCounter = 0;
  }
  function uniqueId(prefix) {
    const id = ++idCounter + "";
    return prefix ? prefix + id : id;
  }
  function rect2bnd(rect) {
    const $document = $__default.default(document);
    if (!rect) {
      return {
        top: 0,
        left: 0,
        width: 0,
        height: 0
      };
    }
    return {
      top: rect.top + $document.scrollTop(),
      left: rect.left + $document.scrollLeft(),
      width: rect.right - rect.left,
      height: rect.bottom - rect.top
    };
  }
  function invertObject(obj) {
    const inverted = {};
    for (const key2 in obj) {
      if (Object.prototype.hasOwnProperty.call(obj, key2)) {
        inverted[obj[key2]] = key2;
      }
    }
    return inverted;
  }
  function namespaceToCamel(namespace, prefix) {
    prefix = prefix || "";
    return prefix + namespace.split(".").map(function(name) {
      return name.substring(0, 1).toUpperCase() + name.substring(1);
    }).join("");
  }
  function debounce(func2, wait, immediate) {
    let timeout;
    return function() {
      const context = this;
      const args = arguments;
      const later = () => {
        timeout = null;
        if (!immediate) {
          func2.apply(context, args);
        }
      };
      const callNow = immediate && !timeout;
      clearTimeout(timeout);
      timeout = setTimeout(later, wait);
      if (callNow) {
        func2.apply(context, args);
      }
    };
  }
  function isValidUrl(url) {
    const expression = /[-a-zA-Z0-9@:%._\+~#=]{2,256}\.[a-z]{2,6}\b([-a-zA-Z0-9@:%_\+.~#?&//=]*)/gi;
    return expression.test(url);
  }
  const func = {
    eq,
    eq2,
    peq2,
    ok,
    fail,
    self: self2,
    not,
    and,
    invoke,
    resetUniqueId,
    uniqueId,
    rect2bnd,
    invertObject,
    namespaceToCamel,
    debounce,
    isValidUrl
  };
  function head(array) {
    return array[0];
  }
  function last(array) {
    return array[array.length - 1];
  }
  function initial(array) {
    return array.slice(0, array.length - 1);
  }
  function tail(array) {
    return array.slice(1);
  }
  function find(array, pred) {
    for (let idx = 0, len = array.length; idx < len; idx++) {
      const item = array[idx];
      if (pred(item)) {
        return item;
      }
    }
  }
  function all(array, pred) {
    for (let idx = 0, len = array.length; idx < len; idx++) {
      if (!pred(array[idx])) {
        return false;
      }
    }
    return true;
  }
  function contains(array, item) {
    if (array && array.length && item) {
      if (array.indexOf) {
        return array.indexOf(item) !== -1;
      } else if (array.contains) {
        return array.contains(item);
      }
    }
    return false;
  }
  function sum(array, fn) {
    fn = fn || func.self;
    return array.reduce(function(memo, v) {
      return memo + fn(v);
    }, 0);
  }
  function from(collection) {
    const result = [];
    const length = collection.length;
    let idx = -1;
    while (++idx < length) {
      result[idx] = collection[idx];
    }
    return result;
  }
  function isEmpty$1(array) {
    return !array || !array.length;
  }
  function clusterBy(array, fn) {
    if (!array.length) {
      return [];
    }
    const aTail = tail(array);
    return aTail.reduce(function(memo, v) {
      const aLast = last(memo);
      if (fn(last(aLast), v)) {
        aLast[aLast.length] = v;
      } else {
        memo[memo.length] = [v];
      }
      return memo;
    }, [[head(array)]]);
  }
  function compact(array) {
    const aResult = [];
    for (let idx = 0, len = array.length; idx < len; idx++) {
      if (array[idx]) {
        aResult.push(array[idx]);
      }
    }
    return aResult;
  }
  function unique(array) {
    const results = [];
    for (let idx = 0, len = array.length; idx < len; idx++) {
      if (!contains(results, array[idx])) {
        results.push(array[idx]);
      }
    }
    return results;
  }
  function next(array, item) {
    if (array && array.length && item) {
      const idx = array.indexOf(item);
      return idx === -1 ? null : array[idx + 1];
    }
    return null;
  }
  function prev(array, item) {
    if (array && array.length && item) {
      const idx = array.indexOf(item);
      return idx === -1 ? null : array[idx - 1];
    }
    return null;
  }
  const lists = {
    head,
    last,
    initial,
    tail,
    prev,
    next,
    find,
    contains,
    all,
    sum,
    from,
    isEmpty: isEmpty$1,
    clusterBy,
    compact,
    unique
  };
  function isNamed($node) {
    return ["aria-label", "aria-labelledby", "title"].some((name) => {
      var _a;
      return (_a = $node.attr(name)) == null ? void 0 : _a.trim();
    });
  }
  function labelText(note) {
    const labels = Array.from(note.labels || []);
    return labels.map((label) => {
      const walker = document.createTreeWalker(label, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT, (node) => node instanceof Element && node.matches('textarea, input, select, button, script, style, .note-editor, [aria-hidden="true"]') ? NodeFilter.FILTER_REJECT : NodeFilter.FILTER_ACCEPT);
      let text = "";
      while (walker.nextNode()) {
        text += walker.currentNode.nodeValue || "";
      }
      return text;
    }).join(" ").replace(/\s+/g, " ").trim();
  }
  function nameEditable($editable, $note, defaultName) {
    if (isNamed($editable)) {
      return;
    }
    $editable.attr("aria-label", $note.attr("aria-label") || labelText($note[0]) || defaultName);
    const labelledby = $note.attr("aria-labelledby");
    if (labelledby) {
      $editable.attr("aria-labelledby", labelledby);
    }
  }
  const NBSP_CHAR = String.fromCharCode(160);
  const ZERO_WIDTH_NBSP_CHAR = "\uFEFF";
  function isEditable(node) {
    return node && $__default.default(node).hasClass("note-editable");
  }
  function isControlSizing(node) {
    return node && $__default.default(node).hasClass("note-control-sizing");
  }
  function makePredByNodeName(nodeName) {
    nodeName = nodeName.toUpperCase();
    return function(node) {
      return node && node.nodeName.toUpperCase() === nodeName;
    };
  }
  function isText(node) {
    return node && node.nodeType === 3;
  }
  function isElement(node) {
    return node && node.nodeType === 1;
  }
  function isVoid(node) {
    return node && /^BR|^IMG|^HR|^IFRAME|^BUTTON|^INPUT|^AUDIO|^VIDEO|^EMBED/.test(node.nodeName.toUpperCase());
  }
  function isPara(node) {
    if (isEditable(node)) {
      return false;
    }
    return node && /^DIV|^P|^LI|^H[1-7]/.test(node.nodeName.toUpperCase());
  }
  function isHeading(node) {
    return node && /^H[1-7]/.test(node.nodeName.toUpperCase());
  }
  const isPre = makePredByNodeName("PRE");
  const isLi = makePredByNodeName("LI");
  function isPurePara(node) {
    return isPara(node) && !isLi(node);
  }
  const isTable = makePredByNodeName("TABLE");
  const isData = makePredByNodeName("DATA");
  function isInline(node) {
    return !isBodyContainer(node) && !isList(node) && !isHr(node) && !isPara(node) && !isTable(node) && !isBlockquote(node) && !isData(node);
  }
  function isList(node) {
    return node && /^UL|^OL/.test(node.nodeName.toUpperCase());
  }
  const isHr = makePredByNodeName("HR");
  function isCell(node) {
    return node && /^T[DH]$/.test(node.nodeName.toUpperCase());
  }
  const isBlockquote = makePredByNodeName("BLOCKQUOTE");
  function isBodyContainer(node) {
    return isCell(node) || isBlockquote(node) || isEditable(node);
  }
  const isAnchor = makePredByNodeName("A");
  function isParaInline(node) {
    return isInline(node) && !!ancestor(node, isPara);
  }
  function isBodyInline(node) {
    return isInline(node) && !ancestor(node, isPara);
  }
  const isBody = makePredByNodeName("BODY");
  function isClosestSibling(nodeA, nodeB) {
    return nodeA.nextSibling === nodeB || nodeA.previousSibling === nodeB;
  }
  function withClosestSiblings(node, pred) {
    pred = pred || func.ok;
    const siblings = [];
    if (node.previousSibling && pred(node.previousSibling)) {
      siblings.push(node.previousSibling);
    }
    siblings.push(node);
    if (node.nextSibling && pred(node.nextSibling)) {
      siblings.push(node.nextSibling);
    }
    return siblings;
  }
  const blankHTML = env.isMSIE && env.browserVersion < 11 ? "&nbsp;" : "<br>";
  function nodeLength(node) {
    if (isText(node)) {
      return node.nodeValue.length;
    }
    if (node) {
      return node.childNodes.length;
    }
    return 0;
  }
  function deepestChildIsEmpty(node) {
    do {
      if (node.firstElementChild === null || node.firstElementChild.innerHTML === "") break;
    } while (node = node.firstElementChild);
    return isEmpty(node);
  }
  function isEmpty(node) {
    const len = nodeLength(node);
    if (len === 0) {
      return true;
    } else if (!isText(node) && len === 1 && node.innerHTML === blankHTML) {
      return true;
    } else if (lists.all(node.childNodes, isText) && node.innerHTML === "") {
      return true;
    }
    return false;
  }
  function paddingBlankHTML(node) {
    if (!isVoid(node) && !nodeLength(node)) {
      node.innerHTML = blankHTML;
    }
  }
  function ancestor(node, pred) {
    while (node) {
      if (pred(node)) {
        return node;
      }
      if (isEditable(node)) {
        break;
      }
      node = node.parentNode;
    }
    return null;
  }
  function singleChildAncestor(node, pred) {
    node = node.parentNode;
    while (node) {
      if (nodeLength(node) !== 1) {
        break;
      }
      if (pred(node)) {
        return node;
      }
      if (isEditable(node)) {
        break;
      }
      node = node.parentNode;
    }
    return null;
  }
  function listAncestor(node, pred) {
    pred = pred || func.fail;
    const ancestors = [];
    ancestor(node, function(el) {
      if (!isEditable(el)) {
        ancestors.push(el);
      }
      return pred(el);
    });
    return ancestors;
  }
  function lastAncestor(node, pred) {
    const ancestors = listAncestor(node);
    return lists.last(ancestors.filter(pred));
  }
  function commonAncestor(nodeA, nodeB) {
    const ancestors = listAncestor(nodeA);
    for (let n = nodeB; n; n = n.parentNode) {
      if (ancestors.indexOf(n) > -1) return n;
    }
    return null;
  }
  function listPrev(node, pred) {
    pred = pred || func.fail;
    const nodes = [];
    while (node) {
      if (pred(node)) {
        break;
      }
      nodes.push(node);
      node = node.previousSibling;
    }
    return nodes;
  }
  function listNext(node, pred) {
    pred = pred || func.fail;
    const nodes = [];
    while (node) {
      if (pred(node)) {
        break;
      }
      nodes.push(node);
      node = node.nextSibling;
    }
    return nodes;
  }
  function listDescendant(node, pred) {
    const descendants = [];
    pred = pred || func.ok;
    (function fnWalk(current) {
      if (node !== current && pred(current)) {
        descendants.push(current);
      }
      for (let idx = 0, len = current.childNodes.length; idx < len; idx++) {
        fnWalk(current.childNodes[idx]);
      }
    })(node);
    return descendants;
  }
  function wrap$1(node, wrapperName) {
    const parent = node.parentNode;
    const wrapper = $__default.default("<" + wrapperName + ">")[0];
    parent.insertBefore(wrapper, node);
    wrapper.appendChild(node);
    return wrapper;
  }
  function insertAfter(node, preceding) {
    const next2 = preceding.nextSibling;
    let parent = preceding.parentNode;
    if (next2) {
      parent.insertBefore(node, next2);
    } else {
      parent.appendChild(node);
    }
    return node;
  }
  function appendChildNodes(node, aChild, isSkipPaddingBlankHTML) {
    $__default.default.each(aChild, function(idx, child) {
      if (!isSkipPaddingBlankHTML && isLi(node) && node.firstChild === null && isList(child)) {
        node.appendChild(create("br"));
      }
      node.appendChild(child);
    });
    return node;
  }
  function isLeftEdgePoint(point) {
    return point.offset === 0;
  }
  function isRightEdgePoint(point) {
    return point.offset === nodeLength(point.node);
  }
  function isEdgePoint(point) {
    return isLeftEdgePoint(point) || isRightEdgePoint(point);
  }
  function isLeftEdgeOf(node, ancestor2) {
    while (node && node !== ancestor2) {
      if (position(node) !== 0) {
        return false;
      }
      node = node.parentNode;
    }
    return true;
  }
  function isRightEdgeOf(node, ancestor2) {
    if (!ancestor2) {
      return false;
    }
    while (node && node !== ancestor2) {
      if (position(node) !== nodeLength(node.parentNode) - 1) {
        return false;
      }
      node = node.parentNode;
    }
    return true;
  }
  function isLeftEdgePointOf(point, ancestor2) {
    return isLeftEdgePoint(point) && isLeftEdgeOf(point.node, ancestor2);
  }
  function isRightEdgePointOf(point, ancestor2) {
    return isRightEdgePoint(point) && isRightEdgeOf(point.node, ancestor2);
  }
  function position(node) {
    let offset = 0;
    while (node = node.previousSibling) {
      offset += 1;
    }
    return offset;
  }
  function hasChildren(node) {
    return !!(node && node.childNodes && node.childNodes.length);
  }
  function prevPoint(point, isSkipInnerOffset) {
    let node;
    let offset;
    if (point.offset === 0) {
      if (isEditable(point.node)) {
        return null;
      }
      node = point.node.parentNode;
      offset = position(point.node);
    } else if (hasChildren(point.node)) {
      node = point.node.childNodes[point.offset - 1];
      offset = nodeLength(node);
    } else {
      node = point.node;
      offset = isSkipInnerOffset ? 0 : point.offset - 1;
    }
    return {
      node,
      offset
    };
  }
  function nextPoint(point, isSkipInnerOffset) {
    let node, offset;
    if (nodeLength(point.node) === point.offset) {
      if (isEditable(point.node)) {
        return null;
      }
      if (isText(point.node.nextSibling)) {
        node = point.node.nextSibling;
        offset = 0;
      } else {
        node = point.node.parentNode;
        offset = position(point.node) + 1;
      }
    } else if (hasChildren(point.node)) {
      node = point.node.childNodes[point.offset];
      offset = 0;
    } else {
      node = point.node;
      offset = isSkipInnerOffset ? nodeLength(point.node) : point.offset + 1;
    }
    return {
      node,
      offset
    };
  }
  function nextPointWithEmptyNode(point, isSkipInnerOffset) {
    let node, offset = 0;
    if (nodeLength(point.node) === point.offset) {
      if (isEditable(point.node)) {
        return null;
      }
      node = point.node.parentNode;
      offset = position(point.node) + 1;
      if (isEditable(node)) {
        node = point.node.nextSibling;
        offset = 0;
      }
    } else if (hasChildren(point.node)) {
      node = point.node.childNodes[point.offset];
      offset = 0;
    } else {
      node = point.node;
      offset = isSkipInnerOffset ? nodeLength(point.node) : point.offset + 1;
    }
    return {
      node,
      offset
    };
  }
  function isSamePoint(pointA, pointB) {
    return pointA.node === pointB.node && pointA.offset === pointB.offset;
  }
  function isVisiblePoint(point) {
    if (isText(point.node) || !hasChildren(point.node) || isEmpty(point.node)) {
      return true;
    }
    const leftNode = point.node.childNodes[point.offset - 1];
    const rightNode = point.node.childNodes[point.offset];
    if ((!leftNode || isVoid(leftNode)) && (!rightNode || isVoid(rightNode)) || isTable(rightNode)) {
      return true;
    }
    return false;
  }
  function prevPointUntil(point, pred) {
    while (point) {
      if (pred(point)) {
        return point;
      }
      point = prevPoint(point);
    }
    return null;
  }
  function nextPointUntil(point, pred) {
    while (point) {
      if (pred(point)) {
        return point;
      }
      point = nextPoint(point);
    }
    return null;
  }
  function isCharPoint(point) {
    if (!isText(point.node)) {
      return false;
    }
    const ch = point.node.nodeValue.charAt(point.offset - 1);
    return ch && (ch !== " " && ch !== NBSP_CHAR);
  }
  function isSpacePoint(point) {
    if (!isText(point.node)) {
      return false;
    }
    const ch = point.node.nodeValue.charAt(point.offset - 1);
    return ch === " " || ch === NBSP_CHAR;
  }
  function walkPoint(startPoint, endPoint, handler, isSkipInnerOffset) {
    let point = startPoint;
    while (point && point.node) {
      handler(point);
      if (isSamePoint(point, endPoint)) {
        break;
      }
      const isSkipOffset = isSkipInnerOffset && startPoint.node !== point.node && endPoint.node !== point.node;
      point = nextPointWithEmptyNode(point, isSkipOffset);
    }
  }
  function makeOffsetPath(ancestor2, node) {
    const ancestors = listAncestor(node, func.eq(ancestor2));
    return ancestors.map(position).reverse();
  }
  function fromOffsetPath(ancestor2, offsets) {
    let current = ancestor2;
    for (let i = 0, len = offsets.length; i < len && hasChildren(current); i++) {
      if (current.childNodes.length <= offsets[i]) {
        current = current.childNodes[current.childNodes.length - 1];
      } else {
        current = current.childNodes[offsets[i]];
      }
    }
    return current;
  }
  function splitNode(point, options) {
    let isSkipPaddingBlankHTML = options && options.isSkipPaddingBlankHTML;
    const isNotSplitEdgePoint = options && options.isNotSplitEdgePoint;
    const isDiscardEmptySplits = options && options.isDiscardEmptySplits;
    if (isDiscardEmptySplits) {
      isSkipPaddingBlankHTML = true;
    }
    if (isEdgePoint(point) && (isText(point.node) || isNotSplitEdgePoint)) {
      if (isLeftEdgePoint(point)) {
        return point.node;
      } else if (isRightEdgePoint(point)) {
        return point.node.nextSibling;
      }
    }
    if (isText(point.node)) {
      const offset = Math.min(point.offset, point.node.length);
      return point.node.splitText(offset);
    } else {
      const childNode = point.node.childNodes[point.offset];
      let childNodes = listNext(childNode);
      const clone = insertAfter(point.node.cloneNode(false), point.node);
      appendChildNodes(clone, childNodes);
      if (!isSkipPaddingBlankHTML) {
        paddingBlankHTML(point.node);
        paddingBlankHTML(clone);
      }
      if (isDiscardEmptySplits) {
        if (isEmpty(point.node)) {
          remove(point.node, true);
        }
        if (isEmpty(clone)) {
          remove(clone, true);
          return point.node.nextSibling;
        }
      }
      return clone;
    }
  }
  function splitTree(root, point, options) {
    let ancestors = listAncestor(point.node, func.eq(root));
    if (!ancestors.length) {
      return null;
    } else if (ancestors.length === 1) {
      return splitNode(point, options);
    }
    if (ancestors.length > 2) {
      let domList = ancestors.slice(0, ancestors.length - 1);
      let ifHasNextSibling = domList.find((item) => item.nextSibling);
      if (ifHasNextSibling && point.offset != 0 && isRightEdgePoint(point)) {
        let nestSibling = ifHasNextSibling.nextSibling;
        let textNode;
        if (nestSibling.nodeType == 1 && !nestSibling.firstChild) {
          point = {
            node: nestSibling.parentNode,
            offset: position(nestSibling)
          };
          ancestors = listAncestor(point.node, func.eq(root));
        } else if (nestSibling.nodeType == 1) {
          textNode = nestSibling.childNodes[0];
          ancestors = listAncestor(textNode, func.eq(root));
          point = {
            node: textNode,
            offset: 0
          };
        } else if (nestSibling.nodeType == 3 && !nestSibling.data.match(/[\n\r]/g)) {
          textNode = nestSibling;
          ancestors = listAncestor(textNode, func.eq(root));
          point = {
            node: textNode,
            offset: 0
          };
        }
      }
    }
    if (ancestors.length === 1) {
      return splitNode(point, options);
    }
    return ancestors.reduce(function(node, parent) {
      if (node === point.node) {
        node = splitNode(point, options);
      }
      return splitNode({
        node: parent,
        offset: node ? position(node) : nodeLength(parent)
      }, options);
    });
  }
  function splitPoint(point, isInline2) {
    const pred = isInline2 ? isPara : isBodyContainer;
    const ancestors = listAncestor(point.node, pred);
    const topAncestor = lists.last(ancestors) || point.node;
    let splitRoot, container;
    if (pred(topAncestor)) {
      splitRoot = ancestors[ancestors.length - 2];
      container = topAncestor;
    } else {
      splitRoot = topAncestor;
      container = splitRoot.parentNode;
    }
    let pivot = splitRoot && splitTree(splitRoot, point, {
      isSkipPaddingBlankHTML: isInline2,
      isNotSplitEdgePoint: isInline2
    });
    if (!pivot && container === point.node) {
      pivot = point.node.childNodes[point.offset];
    }
    return {
      rightNode: pivot,
      container
    };
  }
  function create(nodeName) {
    return document.createElement(nodeName);
  }
  function createText(text) {
    return document.createTextNode(text);
  }
  function remove(node, isRemoveChild) {
    if (!node || !node.parentNode) {
      return;
    }
    if (node.removeNode) {
      return node.removeNode(isRemoveChild);
    }
    const parent = node.parentNode;
    if (!isRemoveChild) {
      const nodes = [];
      for (let i = 0, len = node.childNodes.length; i < len; i++) {
        nodes.push(node.childNodes[i]);
      }
      for (let i = 0, len = nodes.length; i < len; i++) {
        parent.insertBefore(nodes[i], node);
      }
    }
    parent.removeChild(node);
  }
  function removeWhile(node, pred) {
    while (node) {
      if (isEditable(node) || !pred(node)) {
        break;
      }
      const parent = node.parentNode;
      remove(node);
      node = parent;
    }
  }
  function replace(node, nodeName) {
    if (node.nodeName.toUpperCase() === nodeName.toUpperCase()) {
      return node;
    }
    const newNode = create(nodeName);
    if (node.style.cssText) {
      newNode.style.cssText = node.style.cssText;
    }
    appendChildNodes(newNode, lists.from(node.childNodes));
    insertAfter(newNode, node);
    remove(node);
    return newNode;
  }
  const isTextarea = makePredByNodeName("TEXTAREA");
  function value($node, stripLinebreaks) {
    const val = isTextarea($node[0]) ? $node.val() : $node.html();
    if (stripLinebreaks) {
      return val.replace(/[\n\r]/g, "");
    }
    return val;
  }
  function html($node, isNewlineOnBlock) {
    let markup = value($node);
    if (isNewlineOnBlock) {
      const regexTag = /<(\/?)(\b(?!!)[^>\s]*)(.*?)(\s*\/?>)/g;
      markup = markup.replace(regexTag, function(match, endSlash, name) {
        name = name.toUpperCase();
        const isEndOfInlineContainer = /^DIV|^TD|^TH|^P|^LI|^H[1-7]/.test(name) && !!endSlash;
        const isBlockNode = /^BLOCKQUOTE|^TABLE|^TBODY|^TR|^HR|^UL|^OL/.test(name);
        return match + (isEndOfInlineContainer || isBlockNode ? "\n" : "");
      });
      markup = markup.trim();
    }
    return markup;
  }
  function posFromPlaceholder(placeholder) {
    const $placeholder = $__default.default(placeholder);
    const pos = $placeholder.offset();
    const height = $placeholder.outerHeight(true);
    return {
      left: pos.left,
      top: pos.top + height
    };
  }
  function attachEvents($node, events) {
    Object.keys(events).forEach(function(key2) {
      $node.on(key2, events[key2]);
    });
  }
  function detachEvents($node, events) {
    Object.keys(events).forEach(function(key2) {
      $node.off(key2, events[key2]);
    });
  }
  function isCustomStyleTag(node) {
    return node && !isText(node) && lists.contains(node.classList, "note-styletag");
  }
  const dom = {
    /** @property {String} NBSP_CHAR */
    NBSP_CHAR,
    /** @property {String} ZERO_WIDTH_NBSP_CHAR */
    ZERO_WIDTH_NBSP_CHAR,
    /** @property {String} blank */
    blank: blankHTML,
    /** @property {String} emptyPara */
    emptyPara: `<p>${blankHTML}</p>`,
    makePredByNodeName,
    isEditable,
    isControlSizing,
    isText,
    isElement,
    isVoid,
    isPara,
    isPurePara,
    isHeading,
    isInline,
    isBlock: func.not(isInline),
    isBodyInline,
    isBody,
    isParaInline,
    isPre,
    isList,
    isTable,
    isData,
    isCell,
    isBlockquote,
    isBodyContainer,
    isAnchor,
    isDiv: makePredByNodeName("DIV"),
    isLi,
    isBR: makePredByNodeName("BR"),
    isSpan: makePredByNodeName("SPAN"),
    isB: makePredByNodeName("B"),
    isU: makePredByNodeName("U"),
    isS: makePredByNodeName("S"),
    isI: makePredByNodeName("I"),
    isImg: makePredByNodeName("IMG"),
    isTextarea,
    deepestChildIsEmpty,
    isEmpty,
    isEmptyAnchor: func.and(isAnchor, isEmpty),
    isClosestSibling,
    withClosestSiblings,
    nodeLength,
    isLeftEdgePoint,
    isRightEdgePoint,
    isEdgePoint,
    isLeftEdgeOf,
    isRightEdgeOf,
    isLeftEdgePointOf,
    isRightEdgePointOf,
    prevPoint,
    nextPoint,
    nextPointWithEmptyNode,
    isSamePoint,
    isVisiblePoint,
    prevPointUntil,
    nextPointUntil,
    isCharPoint,
    isSpacePoint,
    walkPoint,
    ancestor,
    singleChildAncestor,
    listAncestor,
    lastAncestor,
    listNext,
    listPrev,
    listDescendant,
    commonAncestor,
    wrap: wrap$1,
    insertAfter,
    appendChildNodes,
    position,
    hasChildren,
    makeOffsetPath,
    fromOffsetPath,
    splitTree,
    splitPoint,
    create,
    createText,
    remove,
    removeWhile,
    replace,
    html,
    value,
    posFromPlaceholder,
    attachEvents,
    detachEvents,
    isCustomStyleTag
  };
  class Context {
    /**
     * @param {jQuery} $note
     * @param {Object} options
     */
    constructor($note, options) {
      this.$note = $note;
      this.memos = {};
      this.modules = {};
      this.layoutInfo = {};
      this.options = $__default.default.extend(true, {}, options);
      $__default.default.summernote.ui = $__default.default.summernote.ui_template(this.options);
      this.ui = $__default.default.summernote.ui;
      this.initialize();
    }
    /**
     * create layout and initialize modules and other resources
     */
    initialize() {
      this.layoutInfo = this.ui.createLayout(this.$note);
      this._initialize();
      this.$note.hide();
      return this;
    }
    /**
     * destroy modules and other resources and remove layout
     */
    destroy() {
      this._destroy();
      this.$note.removeData("summernote");
      this.ui.removeLayout(this.$note, this.layoutInfo);
    }
    /**
     * clear the contents, destroy modules and other resources and initialize them again
     */
    reset() {
      const disabled = this.isDisabled();
      this.code(dom.emptyPara);
      this._destroy();
      this._initialize();
      if (disabled) {
        this.disable();
      }
    }
    _initialize() {
      this.options.id = func.uniqueId(Date.now());
      this.options.container = this.options.container || this.layoutInfo.editor;
      const buttons = $__default.default.extend({}, this.options.buttons);
      Object.keys(buttons).forEach((key2) => {
        this.memo("button." + key2, buttons[key2]);
      });
      const modules = $__default.default.extend({}, this.options.modules, $__default.default.summernote.plugins || {});
      Object.keys(modules).forEach((key2) => {
        this.module(key2, modules[key2], true);
      });
      Object.keys(this.modules).forEach((key2) => {
        this.initializeModule(key2);
      });
    }
    _destroy() {
      Object.keys(this.modules).reverse().forEach((key2) => {
        this.removeModule(key2);
      });
      Object.keys(this.memos).forEach((key2) => {
        this.removeMemo(key2);
      });
      this.triggerEvent("destroy", this);
    }
    code(html2) {
      const isActivated = this.invoke("codeview.isActivated");
      if (html2 === void 0) {
        this.invoke("codeview.sync");
        return isActivated ? this.layoutInfo.codable.val() : this.layoutInfo.editable.html();
      } else {
        if (isActivated) {
          this.invoke("codeview.sync", html2);
        } else {
          const isChange = this.layoutInfo.editable.html() !== html2;
          if (isChange) {
            this.invoke("editor.recordChanges");
          }
          this.layoutInfo.editable.html(html2);
          if (isChange) {
            this.invoke("editor.recordChanges");
          }
        }
        this.$note.val(html2);
        this.triggerEvent("change", html2, this.layoutInfo.editable);
      }
    }
    isDisabled() {
      return this.layoutInfo.editable.attr("contenteditable") === "false";
    }
    enable() {
      this.layoutInfo.editable.attr("contenteditable", "true");
      this.invoke("toolbar.activate", true);
      this.triggerEvent("disable", false);
      this.options.editing = true;
    }
    disable() {
      if (this.invoke("codeview.isActivated")) {
        this.invoke("codeview.deactivate");
      }
      this.layoutInfo.editable.attr("contenteditable", "false");
      this.options.editing = false;
      this.invoke("toolbar.deactivate", true);
      this.triggerEvent("disable", true);
    }
    triggerEvent() {
      const namespace = lists.head(arguments);
      const args = lists.tail(lists.from(arguments));
      const callback = this.options.callbacks[func.namespaceToCamel(namespace, "on")];
      if (callback) {
        callback.apply(this.$note[0], args);
      }
      this.$note.trigger("summernote." + namespace, args);
    }
    initializeModule(key2) {
      const module2 = this.modules[key2];
      module2.shouldInitialize = module2.shouldInitialize || func.ok;
      if (!module2.shouldInitialize()) {
        return;
      }
      if (module2.initialize) {
        module2.initialize();
      }
      if (module2.events) {
        dom.attachEvents(this.$note, module2.events);
      }
    }
    module(key2, ModuleClass, withoutIntialize) {
      if (arguments.length === 1) {
        return this.modules[key2];
      }
      this.modules[key2] = new ModuleClass(this);
      if (!withoutIntialize) {
        this.initializeModule(key2);
      }
    }
    removeModule(key2) {
      const module2 = this.modules[key2];
      if (module2.shouldInitialize()) {
        if (module2.events) {
          dom.detachEvents(this.$note, module2.events);
        }
        if (module2.destroy) {
          module2.destroy();
        }
      }
      delete this.modules[key2];
    }
    memo(key2, obj) {
      if (arguments.length === 1) {
        return this.memos[key2];
      }
      this.memos[key2] = obj;
    }
    removeMemo(key2) {
      if (this.memos[key2] && this.memos[key2].destroy) {
        this.memos[key2].destroy();
      }
      delete this.memos[key2];
    }
    /**
     * Some buttons need to change their visual style immediately once they get pressed
     */
    createInvokeHandlerAndUpdateState(namespace, value2) {
      return (event) => {
        this.createInvokeHandler(namespace, value2)(event);
        this.invoke("buttons.updateCurrentStyle");
      };
    }
    createInvokeHandler(namespace, value2) {
      return (event) => {
        event.preventDefault();
        const $target = $__default.default(event.target);
        this.invoke(namespace, value2 || $target.closest("[data-value]").data("value"), $target);
      };
    }
    invoke() {
      const namespace = lists.head(arguments);
      const args = lists.tail(lists.from(arguments));
      const splits = namespace.split(".");
      const hasSeparator = splits.length > 1;
      const moduleName = hasSeparator && lists.head(splits);
      const methodName = hasSeparator ? lists.last(splits) : lists.head(splits);
      const module2 = this.modules[moduleName || "editor"];
      if (!moduleName && typeof this[methodName] === "function") {
        return this[methodName].apply(this, args);
      } else if (module2 && typeof module2[methodName] === "function" && module2.shouldInitialize()) {
        return module2[methodName].apply(module2, args);
      }
    }
  }
  $__default.default.fn.extend({
    /**
     * Summernote API
     *
     * @param {Object|String}
     * @return {this}
     */
    summernote: function() {
      const type = typeof lists.head(arguments);
      const isExternalAPICalled = type === "string";
      const hasInitOptions = type === "object";
      const options = $__default.default.extend({}, $__default.default.summernote.options, hasInitOptions ? lists.head(arguments) : {});
      options.langInfo = $__default.default.extend(true, {}, $__default.default.summernote.lang["en-US"], $__default.default.summernote.lang[options.lang]);
      options.icons = $__default.default.extend(true, {}, $__default.default.summernote.options.icons, options.icons);
      options.tooltip = options.tooltip === "auto" ? !env.isSupportTouch : options.tooltip;
      this.each((idx, note) => {
        const $note2 = $__default.default(note);
        if (!$note2.data("summernote")) {
          const context = new Context($note2, options);
          $note2.data("summernote", context);
          $note2.data("summernote").triggerEvent("init", context.layoutInfo);
          nameEditable(context.layoutInfo.editable, $note2, options.langInfo.options.editor);
        }
      });
      const $note = this.first();
      if ($note.length) {
        const context = $note.data("summernote");
        if (isExternalAPICalled) {
          return context.invoke.apply(context, lists.from(arguments));
        } else if (options.focus) {
          context.invoke("editor.focus");
        }
      }
      return this;
    }
  });
  function textRangeToPoint(textRange, isStart) {
    let container = textRange.parentElement();
    let offset;
    const tester = document.body.createTextRange();
    let prevContainer;
    const childNodes = lists.from(container.childNodes);
    for (offset = 0; offset < childNodes.length; offset++) {
      if (dom.isText(childNodes[offset])) {
        continue;
      }
      tester.moveToElementText(childNodes[offset]);
      if (tester.compareEndPoints("StartToStart", textRange) >= 0) {
        break;
      }
      prevContainer = childNodes[offset];
    }
    if (offset !== 0 && dom.isText(childNodes[offset - 1])) {
      const textRangeStart = document.body.createTextRange();
      let curTextNode = null;
      textRangeStart.moveToElementText(prevContainer || container);
      textRangeStart.collapse(!prevContainer);
      curTextNode = prevContainer ? prevContainer.nextSibling : container.firstChild;
      const pointTester = textRange.duplicate();
      pointTester.setEndPoint("StartToStart", textRangeStart);
      let textCount = pointTester.text.replace(/[\r\n]/g, "").length;
      while (textCount > curTextNode.nodeValue.length && curTextNode.nextSibling) {
        textCount -= curTextNode.nodeValue.length;
        curTextNode = curTextNode.nextSibling;
      }
      curTextNode.nodeValue;
      if (isStart && curTextNode.nextSibling && dom.isText(curTextNode.nextSibling) && textCount === curTextNode.nodeValue.length) {
        textCount -= curTextNode.nodeValue.length;
        curTextNode = curTextNode.nextSibling;
      }
      container = curTextNode;
      offset = textCount;
    }
    return {
      cont: container,
      offset
    };
  }
  function pointToTextRange(point) {
    const textRangeInfo = function(container, offset) {
      let node, isCollapseToStart;
      if (dom.isText(container)) {
        const prevTextNodes = dom.listPrev(container, func.not(dom.isText));
        const prevContainer = lists.last(prevTextNodes).previousSibling;
        node = prevContainer || container.parentNode;
        offset += lists.sum(lists.tail(prevTextNodes), dom.nodeLength);
        isCollapseToStart = !prevContainer;
      } else {
        node = container.childNodes[offset] || container;
        if (dom.isText(node)) {
          return textRangeInfo(node, 0);
        }
        offset = 0;
        isCollapseToStart = false;
      }
      return {
        node,
        collapseToStart: isCollapseToStart,
        offset
      };
    };
    const textRange = document.body.createTextRange();
    const info = textRangeInfo(point.node, point.offset);
    textRange.moveToElementText(info.node);
    textRange.collapse(info.collapseToStart);
    textRange.moveStart("character", info.offset);
    return textRange;
  }
  function inlinePrevious(node) {
    while (!node.previousSibling && node.parentNode && dom.isInline(node.parentNode)) {
      node = node.parentNode;
    }
    return node.previousSibling;
  }
  function isBlank$2(node) {
    return !!node && dom.isEmpty(node) && (!dom.isVoid(node) || dom.isBR(node));
  }
  function isBlankText(node) {
    return dom.isText(node) && !/[^ \t\r\n\f]/.test(node.data);
  }
  function isLeftover(node) {
    const leaves = dom.listDescendant(node, (child) => !dom.hasChildren(child));
    return leaves.filter(dom.isBR).length < 2 && leaves.every((leaf) => dom.isBR(leaf) || isBlankText(leaf) || dom.isElement(leaf) && !dom.isVoid(leaf) && !leaf.attributes.length);
  }
  function removeWithEmptyParents(node) {
    let current = node;
    do {
      const parent = current.parentNode;
      dom.remove(current, true);
      current = parent;
    } while (current && !dom.isBodyContainer(current) && lists.all(current.childNodes, isBlankText));
  }
  function toRuns(container) {
    const childNodes = lists.from(container.childNodes);
    const isComment = (node) => node.nodeType === Node.COMMENT_NODE;
    const isFormatting2 = (nodes) => nodes.every((node) => isBlankText(node) || isComment(node));
    const runs = lists.clusterBy(childNodes, (a, b) => dom.isInline(a) === dom.isInline(b)).map((nodes) => ({ isInline: dom.isInline(nodes[0]), nodes }));
    if (runs.length < 2) {
      return runs;
    }
    return runs.map((run) => run.isInline && isFormatting2(run.nodes) ? { isInline: false, nodes: run.nodes.filter(isComment) } : run).filter((run) => run.nodes.length);
  }
  function wrapPointWithPara(point) {
    const isPhrasing2 = (node) => dom.isInline(node) && !dom.listDescendant(node, dom.isBlock).length;
    const isWrapper = (node) => dom.isInline(node) && !isPhrasing2(node) && !/^T/i.test(node.nodeName);
    const container = dom.ancestor(point.node, (node) => dom.isBodyContainer(node) || isWrapper(node));
    if (!container) {
      return point;
    }
    let child;
    if (point.node === container) {
      child = [container.childNodes[point.offset], container.childNodes[point.offset - 1]].find((node) => node && isPhrasing2(node));
    } else {
      child = lists.last(dom.listAncestor(point.node, (node) => node.parentNode === container));
    }
    if (child && isPhrasing2(child)) {
      const isNotPhrasing = func.not(isPhrasing2);
      const siblings = dom.listPrev(child, isNotPhrasing).reverse().concat(dom.listNext(child.nextSibling, isNotPhrasing));
      const offset = point.offset - dom.position(siblings[0]);
      const para2 = dom.wrap(siblings[0], "p");
      dom.appendChildNodes(para2, lists.tail(siblings));
      return point.node === container ? { node: para2, offset } : point;
    }
    if (child) {
      const items = dom.listDescendant(child, (node) => dom.isLi(node) || dom.isCell(node));
      const rng = document.createRange();
      rng.setStart(point.node, point.offset);
      const next2 = items.find((item2) => rng.comparePoint(item2, 0) >= 0);
      const item = next2 || lists.last(items);
      if (item) {
        const itemPoint = { node: item, offset: next2 ? 0 : dom.nodeLength(item) };
        return dom.isLi(item) ? itemPoint : wrapPointWithPara(itemPoint);
      }
    }
    const para = $__default.default(dom.emptyPara)[0];
    container.insertBefore(para, (child ? child.nextSibling : container.childNodes[point.offset]) || null);
    return { node: para, offset: 0 };
  }
  class WrappedRange {
    constructor(sc, so, ec, eo) {
      this.sc = sc;
      this.so = so;
      this.ec = ec;
      this.eo = eo;
      this.isOnEditable = this.makeIsOn(dom.isEditable);
      this.isOnList = this.makeIsOn(dom.isList);
      this.isOnAnchor = this.makeIsOn(dom.isAnchor);
      this.isOnCell = this.makeIsOn(dom.isCell);
      this.isOnData = this.makeIsOn(dom.isData);
    }
    // nativeRange: get nativeRange from sc, so, ec, eo
    nativeRange() {
      if (env.isW3CRangeSupport) {
        const w3cRange = document.createRange();
        w3cRange.setStart(this.sc, Math.min(this.so, dom.nodeLength(this.sc)));
        w3cRange.setEnd(this.ec, Math.min(this.eo, dom.nodeLength(this.ec)));
        return w3cRange;
      } else {
        const textRange = pointToTextRange({
          node: this.sc,
          offset: this.so
        });
        textRange.setEndPoint("EndToEnd", pointToTextRange({
          node: this.ec,
          offset: this.eo
        }));
        return textRange;
      }
    }
    getPoints() {
      return {
        sc: this.sc,
        so: this.so,
        ec: this.ec,
        eo: this.eo
      };
    }
    getStartPoint() {
      return {
        node: this.sc,
        offset: this.so
      };
    }
    getEndPoint() {
      return {
        node: this.ec,
        offset: this.eo
      };
    }
    /**
     * select update visible range
     */
    select() {
      const nativeRng = this.nativeRange();
      if (env.isW3CRangeSupport) {
        const selection = document.getSelection();
        if (selection.rangeCount > 0) {
          selection.removeAllRanges();
        }
        selection.addRange(nativeRng);
      } else {
        nativeRng.select();
      }
      return this;
    }
    /**
     * Scrolls the container down if the start of the range is below its visible part
     *
     * @return {WrappedRange}
     */
    scrollIntoView(container) {
      container = $__default.default(container)[0];
      const box = container.getBoundingClientRect();
      const scale = box.height / container.offsetHeight || 1;
      const element = dom.isElement(this.sc) ? this.sc : this.sc.parentNode;
      const rect = this.collapse(true).getClientRects()[0] || element.getBoundingClientRect();
      const below = (rect.bottom - box.top) / scale - container.clientTop - container.clientHeight;
      if (below > 0) {
        container.scrollTop += Math.ceil(below);
      }
      return this;
    }
    /**
     * @return {WrappedRange}
     */
    normalize() {
      const getVisiblePoint = function(point, isLeftToRight) {
        if (!point) {
          return point;
        }
        if (dom.isVisiblePoint(point)) {
          if (!dom.isEdgePoint(point) || dom.isRightEdgePoint(point) && !isLeftToRight || dom.isLeftEdgePoint(point) && isLeftToRight || dom.isRightEdgePoint(point) && isLeftToRight && dom.isVoid(point.node.nextSibling) || dom.isLeftEdgePoint(point) && !isLeftToRight && dom.isVoid(inlinePrevious(point.node)) || dom.isBlock(point.node) && dom.isEmpty(point.node)) {
            return point;
          }
        }
        const block = dom.ancestor(point.node, dom.isBlock);
        let hasRightNode = false;
        if (!hasRightNode) {
          const prevPoint2 = dom.prevPoint(point) || { node: null };
          hasRightNode = (dom.isLeftEdgePointOf(point, block) || dom.isVoid(prevPoint2.node)) && !isLeftToRight;
        }
        let hasLeftNode = false;
        if (!hasLeftNode) {
          const nextPoint22 = dom.nextPoint(point) || { node: null };
          hasLeftNode = (dom.isRightEdgePointOf(point, block) || dom.isVoid(nextPoint22.node)) && isLeftToRight;
        }
        if (hasRightNode || hasLeftNode) {
          if (dom.isVisiblePoint(point)) {
            return point;
          }
          isLeftToRight = !isLeftToRight;
        }
        const nextPoint2 = isLeftToRight ? dom.nextPointUntil(dom.nextPoint(point), dom.isVisiblePoint) : dom.prevPointUntil(dom.prevPoint(point), dom.isVisiblePoint);
        return nextPoint2 || point;
      };
      const endPoint = getVisiblePoint(this.getEndPoint(), false);
      const startPoint = this.isCollapsed() ? endPoint : getVisiblePoint(this.getStartPoint(), true);
      return new WrappedRange(
        startPoint.node,
        startPoint.offset,
        endPoint.node,
        endPoint.offset
      );
    }
    /**
     * returns matched nodes on range
     *
     * @param {Function} [pred] - predicate function
     * @param {Object} [options]
     * @param {Boolean} [options.includeAncestor]
     * @param {Boolean} [options.fullyContains]
     * @return {Node[]}
     */
    nodes(pred, options) {
      pred = pred || func.ok;
      const includeAncestor = options && options.includeAncestor;
      const fullyContains = options && options.fullyContains;
      const startPoint = this.getStartPoint();
      let endPoint = this.getEndPoint();
      if (!this.isCollapsed() && dom.isEditable(endPoint.node) && endPoint.offset > 0) {
        const lastChild = endPoint.node.childNodes[endPoint.offset - 1];
        endPoint = { node: lastChild, offset: dom.nodeLength(lastChild) };
      }
      const nodes = [];
      const leftEdgeNodes = [];
      dom.walkPoint(startPoint, endPoint, function(point) {
        if (dom.isEditable(point.node)) {
          return;
        }
        let node;
        if (fullyContains) {
          if (dom.isLeftEdgePoint(point)) {
            leftEdgeNodes.push(point.node);
          }
          if (dom.isRightEdgePoint(point) && lists.contains(leftEdgeNodes, point.node)) {
            node = point.node;
          }
        } else if (includeAncestor) {
          node = dom.ancestor(point.node, pred);
        } else {
          node = point.node;
        }
        if (node && pred(node)) {
          nodes.push(node);
        }
      }, true);
      return lists.unique(nodes);
    }
    /**
     * returns commonAncestor of range
     * @return {Element} - commonAncestor
     */
    commonAncestor() {
      return dom.commonAncestor(this.sc, this.ec);
    }
    /**
     * returns expanded range by pred
     *
     * @param {Function} pred - predicate function
     * @return {WrappedRange}
     */
    expand(pred) {
      const startAncestor = dom.ancestor(this.sc, pred);
      const endAncestor = dom.ancestor(this.ec, pred);
      if (!startAncestor && !endAncestor) {
        return new WrappedRange(this.sc, this.so, this.ec, this.eo);
      }
      const boundaryPoints = this.getPoints();
      if (startAncestor) {
        boundaryPoints.sc = startAncestor;
        boundaryPoints.so = 0;
      }
      if (endAncestor) {
        boundaryPoints.ec = endAncestor;
        boundaryPoints.eo = dom.nodeLength(endAncestor);
      }
      return new WrappedRange(
        boundaryPoints.sc,
        boundaryPoints.so,
        boundaryPoints.ec,
        boundaryPoints.eo
      );
    }
    /**
     * @param {Boolean} isCollapseToStart
     * @return {WrappedRange}
     */
    collapse(isCollapseToStart) {
      if (isCollapseToStart) {
        return new WrappedRange(this.sc, this.so, this.sc, this.so);
      } else {
        return new WrappedRange(this.ec, this.eo, this.ec, this.eo);
      }
    }
    /**
     * splitText on range
     */
    splitText() {
      const isSameContainer = this.sc === this.ec;
      const boundaryPoints = this.getPoints();
      if (dom.isText(this.ec) && !dom.isEdgePoint(this.getEndPoint())) {
        this.ec.splitText(this.eo);
      }
      if (dom.isText(this.sc) && !dom.isEdgePoint(this.getStartPoint())) {
        boundaryPoints.sc = this.sc.splitText(this.so);
        boundaryPoints.so = 0;
        if (isSameContainer) {
          boundaryPoints.ec = boundaryPoints.sc;
          boundaryPoints.eo = this.eo - this.so;
        } else if (this.ec === this.sc.parentNode) {
          boundaryPoints.eo++;
        }
      }
      return new WrappedRange(
        boundaryPoints.sc,
        boundaryPoints.so,
        boundaryPoints.ec,
        boundaryPoints.eo
      );
    }
    /**
     * delete contents on range
     * @return {WrappedRange}
     */
    deleteContents() {
      if (this.isCollapsed()) {
        return this;
      }
      if (this.nativeRange().collapsed) {
        return this.collapse(true);
      }
      const rng = this.splitText();
      const contained = rng.nodes(null, {
        fullyContains: true
      });
      const isKept = (node) => /^(?:T[DHR]|TBODY|THEAD|TFOOT|CAPTION|COL|COLGROUP)$/.test(node.nodeName) && !lists.contains(contained, dom.ancestor(node, dom.isTable));
      const nodes = contained.filter((node) => !isKept(node));
      const point = dom.prevPointUntil(rng.getStartPoint(), function(point2) {
        return !lists.contains(nodes, point2.node);
      });
      const emptyParents = [];
      $__default.default.each(nodes, function(idx, node) {
        const parent = node.parentNode;
        if (point.node !== parent && dom.nodeLength(parent) === 1 && !isKept(parent)) {
          emptyParents.push(parent);
        }
        dom.remove(node, false);
      });
      $__default.default.each(emptyParents, function(idx, node) {
        dom.remove(node, false);
      });
      contained.filter((node) => dom.isCell(node) && isKept(node) && !node.firstChild).forEach((node) => {
        node.innerHTML = dom.blank;
      });
      return new WrappedRange(
        point.node,
        point.offset,
        point.node,
        point.offset
      ).normalize();
    }
    /**
     * makeIsOn: return isOn(pred) function
     */
    makeIsOn(pred) {
      return function() {
        const ancestor2 = dom.ancestor(this.sc, pred);
        return !!ancestor2 && ancestor2 === dom.ancestor(this.ec, pred);
      };
    }
    /**
     * @param {Function} pred
     * @return {Boolean}
     */
    isLeftEdgeOf(pred) {
      if (!dom.isLeftEdgePoint(this.getStartPoint())) {
        return false;
      }
      const node = dom.ancestor(this.sc, pred);
      return node && dom.isLeftEdgeOf(this.sc, node);
    }
    /**
     * returns whether range was collapsed or not
     */
    isCollapsed() {
      return this.sc === this.ec && this.so === this.eo;
    }
    /**
     * wrap inline nodes which children of body with paragraph
     *
     * @return {WrappedRange}
     */
    wrapBodyInlineWithPara() {
      if (dom.isBodyContainer(this.sc) && dom.isEmpty(this.sc)) {
        this.sc.innerHTML = dom.emptyPara;
        return new WrappedRange(this.sc.firstChild, 0, this.sc.firstChild, 0);
      }
      const rng = this.normalize();
      const isInPara = (node) => dom.isPara(dom.ancestor(node, (node2) => dom.isPara(node2) || dom.isCell(node2)));
      if (isInPara(this.sc) || isInPara(rng.sc)) {
        return rng;
      }
      let topAncestor;
      if (dom.isInline(rng.sc)) {
        const ancestors = dom.listAncestor(rng.sc, func.not(dom.isInline));
        topAncestor = lists.last(ancestors);
        if (!dom.isInline(topAncestor)) {
          topAncestor = ancestors[ancestors.length - 2] || rng.sc.childNodes[rng.so];
        }
      } else {
        topAncestor = rng.sc.childNodes[rng.so > 0 ? rng.so - 1 : 0];
      }
      if (topAncestor) {
        const isBlock2 = func.not(dom.isInline);
        let inlineSiblings = dom.listPrev(topAncestor, isBlock2).reverse();
        inlineSiblings = inlineSiblings.concat(inlineSiblings.length ? dom.listNext(topAncestor.nextSibling, isBlock2) : []);
        if (inlineSiblings.length) {
          const startNode = this.sc.childNodes[this.so];
          const endNode = this.ec.childNodes[this.eo];
          const para = dom.wrap(lists.head(inlineSiblings), "p");
          dom.appendChildNodes(para, lists.tail(inlineSiblings));
          const start = startNode ? { node: startNode.parentNode, offset: dom.position(startNode) } : this.getStartPoint();
          const end = endNode ? { node: endNode.parentNode, offset: dom.position(endNode) } : this.getEndPoint();
          return new WrappedRange(
            start.node,
            Math.min(start.offset, dom.nodeLength(start.node)),
            end.node,
            Math.min(end.offset, dom.nodeLength(end.node))
          ).normalize();
        }
      }
      return this.normalize();
    }
    /**
     * insert node at current cursor
     *
     * @param {Node} node
     * @param {Boolean} doNotInsertPara - default is false, removes added <p> that's added if true
     * @return {Node}
     */
    insertNode(node, doNotInsertPara = false) {
      let rng = this;
      if (dom.isText(node) || dom.isInline(node)) {
        rng = this.wrapBodyInlineWithPara().deleteContents();
      }
      const info = dom.splitPoint(rng.getStartPoint(), dom.isInline(node));
      if (info.rightNode) {
        info.rightNode.parentNode.insertBefore(node, info.rightNode);
        if (isBlank$2(info.rightNode) && (doNotInsertPara || dom.isPara(node))) {
          info.rightNode.parentNode.removeChild(info.rightNode);
        }
      } else {
        info.container.appendChild(node);
      }
      return node;
    }
    /**
     * Replace the contents of this range with the node and keep the caret where
     * it is. Every browser moves a Range along when text nodes are split or
     * merged, but WebKit does not move the selection.
     *
     * @param {Node} node - a text is merged with the ones next to it
     */
    replaceWithNode(node) {
      const selection = document.getSelection();
      const caret = selection.rangeCount && selection.isCollapsed ? selection.getRangeAt(0).cloneRange() : null;
      this.insertNode(node);
      if (dom.isText(node)) {
        node.parentNode.normalize();
      }
      if (caret && (selection.anchorNode !== caret.startContainer || selection.anchorOffset !== caret.startOffset)) {
        selection.removeAllRanges();
        selection.addRange(caret);
      }
    }
    /**
     * insert html at current cursor
     */
    pasteHTML(markup) {
      markup = ((markup || "") + "").trim();
      return this.insertContents($__default.default("<div></div>").html(markup)[0]);
    }
    /**
     * insert the child nodes of the container at current cursor
     *
     * @param {Node} container
     * @return {Node[]}
     */
    insertContents(container) {
      const runs = toRuns(container);
      const hasBlock = runs.some((run) => !run.isInline);
      const head2 = runs.length && runs[0].isInline ? runs.shift().nodes : [];
      const tail2 = runs.length && runs[runs.length - 1].isInline ? runs.pop().nodes : [];
      const isReplaced = !this.isCollapsed() && lists.from(container.childNodes).some(dom.isInline);
      const inlines = head2.concat(tail2);
      let rng = isReplaced || inlines.length ? this.normalize() : this;
      if (isReplaced) {
        rng = rng.deleteContents();
      }
      let point = rng.getStartPoint();
      let isPlaceholder = false;
      if (inlines.length) {
        if (!dom.ancestor(point.node, dom.isPara)) {
          point = wrapPointWithPara(point);
          isPlaceholder = dom.isEmpty(point.node);
        }
        const info = dom.splitPoint(point, true);
        inlines.forEach((node) => info.container.insertBefore(node, info.rightNode || null));
        point = { node: info.container, offset: dom.position(inlines[0]) + head2.length };
      }
      if (hasBlock) {
        const para = dom.ancestor(point.node, dom.isPara);
        while (para && dom.isRightEdgePoint(point) && !dom.isBodyContainer(point.node)) {
          point = { node: point.node.parentNode, offset: dom.position(point.node) + 1 };
        }
        const isSplit = !dom.isBodyContainer(point.node);
        const { container: container2, rightNode } = dom.splitPoint(point, false);
        runs.forEach((run) => {
          const nodes = run.isInline ? [dom.appendChildNodes(dom.create("P"), run.nodes)] : run.nodes;
          nodes.forEach((node) => container2.insertBefore(node, rightNode || null));
        });
        if (!tail2.length && rightNode && (isSplit || !para)) {
          let first = rightNode;
          while (para && first.firstChild) {
            first = first.firstChild;
          }
          const rightPara = para && dom.ancestor(first, dom.isPara);
          if (rightPara ? isLeftover(rightPara) : isBlank$2(rightNode)) {
            removeWithEmptyParents(rightPara || rightNode);
          }
        }
        if (para && !head2.length && (tail2.length || isPlaceholder || isReplaced) && isLeftover(para)) {
          removeWithEmptyParents(para);
        }
      }
      return head2.concat(...runs.map((run) => run.nodes), tail2);
    }
    /**
     * returns text in range
     *
     * @return {String}
     */
    toString() {
      const nativeRng = this.nativeRange();
      return env.isW3CRangeSupport ? nativeRng.toString() : nativeRng.text;
    }
    /**
     * returns range for word before cursor
     *
     * @param {Boolean} [findAfter] - find after cursor, default: false
     * @return {WrappedRange}
     */
    getWordRange(findAfter) {
      let endPoint = this.getEndPoint();
      if (!dom.isCharPoint(endPoint)) {
        return this;
      }
      const startPoint = dom.prevPointUntil(endPoint, function(point) {
        return !dom.isCharPoint(point);
      });
      if (findAfter) {
        endPoint = dom.nextPointUntil(endPoint, function(point) {
          return !dom.isCharPoint(point);
        });
      }
      return new WrappedRange(
        startPoint.node,
        startPoint.offset,
        endPoint.node,
        endPoint.offset
      );
    }
    /**
     * returns range for words before cursor
     *
     * @param {Boolean} [findAfter] - find after cursor, default: false
     * @return {WrappedRange}
     */
    getWordsRange(findAfter) {
      var endPoint = this.getEndPoint();
      var isNotTextPoint = function(point) {
        return !dom.isCharPoint(point) && !dom.isSpacePoint(point);
      };
      if (isNotTextPoint(endPoint)) {
        return this;
      }
      var startPoint = dom.prevPointUntil(endPoint, isNotTextPoint);
      if (findAfter) {
        endPoint = dom.nextPointUntil(endPoint, isNotTextPoint);
      }
      return new WrappedRange(
        startPoint.node,
        startPoint.offset,
        endPoint.node,
        endPoint.offset
      );
    }
    /**
     * returns range for words before cursor that match with a Regex
     *
     * example:
     *  range: 'hi @Peter Pan'
     *  regex: '/@[a-z ]+/i'
     *  return range: '@Peter Pan'
     *
     * @param {RegExp} [regex]
     * @return {WrappedRange|null}
     */
    getWordsMatchRange(regex) {
      var endPoint = this.getEndPoint();
      var startPoint = dom.prevPointUntil(endPoint, function(point) {
        if (!dom.isCharPoint(point) && !dom.isSpacePoint(point)) {
          return true;
        }
        var rng2 = new WrappedRange(
          point.node,
          point.offset,
          endPoint.node,
          endPoint.offset
        );
        var result2 = regex.exec(rng2.toString());
        return result2 && result2.index === 0;
      });
      var rng = new WrappedRange(
        startPoint.node,
        startPoint.offset,
        endPoint.node,
        endPoint.offset
      );
      var text = rng.toString();
      var result = regex.exec(text);
      if (result && result[0].length === text.length) {
        return rng;
      } else {
        return null;
      }
    }
    /**
     * create offsetPath bookmark
     *
     * @param {Node} editable
     */
    bookmark(editable2) {
      return {
        s: {
          path: dom.makeOffsetPath(editable2, this.sc),
          offset: this.so
        },
        e: {
          path: dom.makeOffsetPath(editable2, this.ec),
          offset: this.eo
        }
      };
    }
    /**
     * create offsetPath bookmark base on paragraph
     *
     * @param {Node[]} paras
     */
    paraBookmark(paras) {
      return {
        s: {
          path: lists.tail(dom.makeOffsetPath(lists.head(paras), this.sc)),
          offset: this.so
        },
        e: {
          path: lists.tail(dom.makeOffsetPath(lists.last(paras), this.ec)),
          offset: this.eo
        }
      };
    }
    /**
     * getClientRects
     * @return {Rect[]}
     */
    getClientRects() {
      const nativeRng = this.nativeRange();
      return nativeRng.getClientRects();
    }
  }
  const range = {
    /**
     * create Range Object From arguments or Browser Selection
     *
     * @param {Node} sc - start container
     * @param {Number} so - start offset
     * @param {Node} ec - end container
     * @param {Number} eo - end offset
     * @return {WrappedRange}
     */
    create: function(sc, so, ec, eo) {
      if (arguments.length === 4) {
        return new WrappedRange(sc, so, ec, eo);
      } else if (arguments.length === 2) {
        ec = sc;
        eo = so;
        return new WrappedRange(sc, so, ec, eo);
      } else {
        let wrappedRange = this.createFromSelection();
        if (!wrappedRange && arguments.length === 1) {
          let bodyElement = arguments[0];
          if (dom.isEditable(bodyElement)) {
            bodyElement = bodyElement.lastChild || bodyElement;
          }
          return this.createFromBodyElement(bodyElement, dom.emptyPara === arguments[0].innerHTML);
        }
        return wrappedRange;
      }
    },
    createFromBodyElement: function(bodyElement, isCollapseToStart = false) {
      var wrappedRange = this.createFromNode(bodyElement);
      return wrappedRange.collapse(isCollapseToStart);
    },
    createFromSelection: function() {
      let sc, so, ec, eo;
      if (env.isW3CRangeSupport) {
        const selection = document.getSelection();
        if (!selection || selection.rangeCount === 0) {
          return null;
        } else if (dom.isBody(selection.anchorNode)) {
          return null;
        }
        const nativeRng = selection.getRangeAt(0);
        sc = nativeRng.startContainer;
        so = nativeRng.startOffset;
        ec = nativeRng.endContainer;
        eo = nativeRng.endOffset;
      } else {
        const textRange = document.selection.createRange();
        const textRangeEnd = textRange.duplicate();
        textRangeEnd.collapse(false);
        const textRangeStart = textRange;
        textRangeStart.collapse(true);
        let startPoint = textRangeToPoint(textRangeStart, true);
        let endPoint = textRangeToPoint(textRangeEnd, false);
        if (dom.isText(startPoint.node) && dom.isLeftEdgePoint(startPoint) && dom.isTextNode(endPoint.node) && dom.isRightEdgePoint(endPoint) && endPoint.node.nextSibling === startPoint.node) {
          startPoint = endPoint;
        }
        sc = startPoint.cont;
        so = startPoint.offset;
        ec = endPoint.cont;
        eo = endPoint.offset;
      }
      return new WrappedRange(sc, so, ec, eo);
    },
    /**
     * @method
     *
     * create WrappedRange from node
     *
     * @param {Node} node
     * @return {WrappedRange}
     */
    createFromNode: function(node) {
      let sc = node;
      let so = 0;
      let ec = node;
      let eo = dom.nodeLength(ec);
      if (dom.isVoid(sc)) {
        so = dom.listPrev(sc).length - 1;
        sc = sc.parentNode;
      }
      if (dom.isBR(ec)) {
        eo = dom.listPrev(ec).length - 1;
        ec = ec.parentNode;
      } else if (dom.isVoid(ec)) {
        eo = dom.listPrev(ec).length;
        ec = ec.parentNode;
      }
      return this.create(sc, so, ec, eo);
    },
    /**
     * create WrappedRange from node after position
     *
     * @param {Node} node
     * @return {WrappedRange}
     */
    createFromNodeBefore: function(node) {
      return this.createFromNode(node).collapse(true);
    },
    /**
     * create WrappedRange from node after position
     *
     * @param {Node} node
     * @return {WrappedRange}
     */
    createFromNodeAfter: function(node) {
      return this.createFromNode(node).collapse();
    },
    /**
     * @method
     *
     * create WrappedRange from bookmark
     *
     * @param {Node} editable
     * @param {Object} bookmark
     * @return {WrappedRange}
     */
    createFromBookmark: function(editable2, bookmark) {
      const sc = dom.fromOffsetPath(editable2, bookmark.s.path);
      const so = bookmark.s.offset;
      const ec = dom.fromOffsetPath(editable2, bookmark.e.path);
      const eo = bookmark.e.offset;
      return new WrappedRange(sc, so, ec, eo);
    },
    /**
     * @method
     *
     * create WrappedRange from paraBookmark
     *
     * @param {Object} bookmark
     * @param {Node[]} paras
     * @return {WrappedRange}
     */
    createFromParaBookmark: function(bookmark, paras) {
      const so = bookmark.s.offset;
      const eo = bookmark.e.offset;
      const sc = dom.fromOffsetPath(lists.head(paras), bookmark.s.path);
      const ec = dom.fromOffsetPath(lists.last(paras), bookmark.e.path);
      return new WrappedRange(sc, so, ec, eo);
    }
  };
  const KEY_MAP = {
    "BACKSPACE": 8,
    "TAB": 9,
    "ENTER": 13,
    "ESCAPE": 27,
    "SPACE": 32,
    "DELETE": 46,
    // Arrow
    "LEFT": 37,
    "UP": 38,
    "RIGHT": 39,
    "DOWN": 40,
    // Number: 0-9
    "NUM0": 48,
    "NUM1": 49,
    "NUM2": 50,
    "NUM3": 51,
    "NUM4": 52,
    "NUM5": 53,
    "NUM6": 54,
    "NUM7": 55,
    "NUM8": 56,
    // Alphabet: a-z
    "B": 66,
    "E": 69,
    "I": 73,
    "J": 74,
    "K": 75,
    "L": 76,
    "R": 82,
    "S": 83,
    "U": 85,
    "V": 86,
    "Y": 89,
    "Z": 90,
    "SLASH": 191,
    "LEFTBRACKET": 219,
    "BACKSLASH": 220,
    "RIGHTBRACKET": 221,
    // Navigation
    "HOME": 36,
    "END": 35,
    "PAGEUP": 33,
    "PAGEDOWN": 34
  };
  const key = {
    /**
     * @method isEdit
     *
     * @param {Number} keyCode
     * @return {Boolean}
     */
    isEdit: (keyCode) => {
      return lists.contains([
        KEY_MAP.BACKSPACE,
        KEY_MAP.TAB,
        KEY_MAP.ENTER,
        KEY_MAP.SPACE,
        KEY_MAP.DELETE
      ], keyCode);
    },
    /**
     * @method isRemove
     *
     * @param {Number} keyCode
     * @return {Boolean}
     */
    isRemove: (keyCode) => {
      return lists.contains([
        KEY_MAP.BACKSPACE,
        KEY_MAP.DELETE
      ], keyCode);
    },
    /**
     * @method isMove
     *
     * @param {Number} keyCode
     * @return {Boolean}
     */
    isMove: (keyCode) => {
      return lists.contains([
        KEY_MAP.LEFT,
        KEY_MAP.UP,
        KEY_MAP.RIGHT,
        KEY_MAP.DOWN
      ], keyCode);
    },
    /**
     * @method isNavigation
     *
     * @param {Number} keyCode
     * @return {Boolean}
     */
    isNavigation: (keyCode) => {
      return lists.contains([
        KEY_MAP.HOME,
        KEY_MAP.END,
        KEY_MAP.PAGEUP,
        KEY_MAP.PAGEDOWN
      ], keyCode);
    },
    /**
     * @property {Object} nameFromCode
     * @property {String} nameFromCode.8 "BACKSPACE"
     */
    nameFromCode: func.invertObject(KEY_MAP),
    code: KEY_MAP
  };
  const HANDLER = /^on[a-z]{3,}$/;
  const URL_ATTRIBUTE = /^(?:(?:xlink:)?href|src|action|formaction|data|poster|background|lowsrc|dynsrc|code|codebase)$/;
  const PLACEHOLDER = /^javascript:(?:void\(0\))?;?$/i;
  const ANIMATION = /^(?:animate(?:motion|transform)?|set)$/;
  const ANIMATED_ATTRIBUTE = /^(?:from|to|by|values)$/;
  const RAW_NAMES = "iframe|noembed|noframes|noscript|plaintext|script|style|textarea|title|xmp";
  const RAW = new RegExp(`^(?:${RAW_NAMES})$`);
  const RAW_TAG = new RegExp(`<(?!iframe(?:\\s[^<>]*)?></iframe>)(?:${RAW_NAMES})(?![^\\s/>])`, "i");
  const REMOVED_WITH_CONTENTS$1 = new RegExp(`^(?:${RAW_NAMES}|applet|embed|frame|frameset|object|svg|math|template)$`);
  const TAG_NAME = /<([a-z][^\t\n\f\r />]*)/gi;
  const ATTRIBUTE = /[\t\n\f\r /]*([^\t\n\f\r />][^\t\n\f\r />=]*)(?:[\t\n\f\r ]*=[\t\n\f\r ]*(?:"([^"]*)"|'([^']*)'|([^\t\n\f\r >"'][^\t\n\f\r >]*)))?/y;
  const MAX_DEPTH = 10;
  function decode(text) {
    if (!text.includes("&")) {
      return text;
    }
    const textarea = document.createElement("textarea");
    textarea.innerHTML = text.replace(/</g, "&lt;");
    return textarea.value;
  }
  function isScriptUrl(url, isDataAllowed) {
    const scheme = /^[a-z]+(?=:)/i.exec(url.replace(/[\0-\x20]/g, ""));
    return !!scheme && (/^(?:java|vb)script$/i.test(scheme[0]) || !isDataAllowed && /^data$/i.test(scheme[0]));
  }
  function isScriptAttribute(tagName, name, value2) {
    if (HANDLER.test(name) || name === "srcdoc") {
      return true;
    }
    if (ANIMATION.test(tagName) && ANIMATED_ATTRIBUTE.test(name)) {
      return value2.split(";").some((url) => isScriptUrl(url, false));
    }
    return URL_ATTRIBUTE.test(name) && isScriptUrl(value2, tagName !== "use") && !(tagName === "a" && name === "href" && PLACEHOLDER.test(value2));
  }
  function isScriptAllowed({ codeviewFilter, codeviewFilterRegex }) {
    return !codeviewFilter || ['<script src="a.js"><\/script>', "<script>a()<\/script>"].some((script) => /<script/i.test(script.replace(codeviewFilterRegex, "")));
  }
  function isForbiddenLink(url, options) {
    return isScriptAttribute("a", "href", String(url)) && !isScriptAllowed(options);
  }
  function isHarmless(markup, isForbidden) {
    var _a, _b, _c;
    let budget = markup.length * 4 + 1e4;
    const tagNames = new RegExp(TAG_NAME.source, TAG_NAME.flags);
    let match;
    while (match = tagNames.exec(markup)) {
      const tagName = match[1].toLowerCase();
      let src;
      let attribute;
      ATTRIBUTE.lastIndex = match.index + match[0].length;
      let end = ATTRIBUTE.lastIndex;
      while (attribute = ATTRIBUTE.exec(markup)) {
        budget -= attribute[0].length;
        if (budget < 0) {
          return false;
        }
        end = ATTRIBUTE.lastIndex;
        const name = attribute[1].toLowerCase();
        const value2 = decode((_c = (_b = (_a = attribute[2]) != null ? _a : attribute[3]) != null ? _b : attribute[4]) != null ? _c : "");
        if (isScriptAttribute(tagName, name, value2)) {
          return false;
        }
        src = name === "src" ? src != null ? src : value2 : src;
      }
      if (/^(?:script|plaintext)$/.test(tagName) || isForbidden(tagName, src, markup.slice(match.index, end) + ">")) {
        return false;
      }
    }
    return true;
  }
  function prefilter(markup) {
    if ($__default.default.htmlPrefilter) {
      return $__default.default.htmlPrefilter(markup);
    }
    const parts = markup.split(">");
    return parts.map((part, idx) => {
      const tag = idx < parts.length - 1 && part.slice(-1) === "/" && /<(?!area|br|col|embed|hr|img|input|link|meta|param)([\w:-]+)/i.exec(part);
      return tag ? `${part.slice(0, -1)}></${tag[1]}` : part;
    }).join(">");
  }
  function isStable(markup, isForbidden) {
    const markups = [markup, prefilter(markup)];
    if (RAW_TAG.test(markup)) {
      markups.push(...markups.map(decode));
    }
    return Array.from(new Set(markups)).every((item) => isHarmless(item, isForbidden));
  }
  function forEachElement(root, callback) {
    root.querySelectorAll("*").forEach((node) => {
      callback(node, Reflect.get(Element.prototype, "localName", node).toLowerCase());
      if (node instanceof HTMLTemplateElement) {
        forEachElement(node.content, callback);
      }
    });
  }
  function parse(markup) {
    const doctype = document.compatMode === "BackCompat" ? "" : "<!DOCTYPE html>";
    const inert = new DOMParser().parseFromString(doctype, "text/html");
    const contents2 = inert.createElement("div");
    try {
      $__default.default.parseHTML(markup, inert, true).forEach((node) => contents2.appendChild(node));
    } catch (e) {
      contents2.innerHTML = markup;
    }
    return contents2;
  }
  function createMarker(markup) {
    const marker = "data-note-" + Math.random().toString(36).slice(2);
    return markup.toLowerCase().includes(marker) ? createMarker(markup) : marker;
  }
  function write(contents2, marker) {
    const { getAttributeNames, removeAttribute } = Element.prototype;
    const copy2 = contents2.cloneNode(true);
    forEachElement(copy2, (node, tagName) => {
      if (tagName === "noembed" && getAttributeNames.call(node)[0] === marker) {
        node.append(marker);
      } else {
        removeAttribute.call(node, marker);
      }
    });
    return copy2.innerHTML.split(`<noembed ${marker}=""`).join("<noscript").split(`${marker}</noembed>`).join("</noscript>").split(`noembed ${marker}`).join("noscript");
  }
  function clean(contents2, isForbidden, depth) {
    const { getAttribute, getAttributeNames, remove: remove2, removeAttribute, replaceWith } = Element.prototype;
    const { cloneNode } = Node.prototype;
    forEachElement(contents2, (node, tagName) => {
      var _a;
      const tag = cloneNode.call(node, false).outerHTML.replace(/<\/[^<]*$/, "");
      const src = (_a = getAttribute.call(node, "src")) != null ? _a : void 0;
      if (/^(?:script|plaintext)$/.test(tagName) || isForbidden(tagName, src, tag)) {
        if (REMOVED_WITH_CONTENTS$1.test(tagName)) {
          remove2.call(node);
        } else {
          replaceWith.call(node, ...Array.from(Reflect.get(Node.prototype, "childNodes", node)));
        }
      } else if (RAW.test(tagName) && !node.firstElementChild && node.textContent.includes("<")) {
        node.textContent = depth < MAX_DEPTH ? disarm(node.textContent, isForbidden, depth + 1) : "";
      } else if (/^(?:pre|listing)$/.test(tagName) && /^\n/.test(node.textContent)) {
        node.prepend("\n");
      }
      getAttributeNames.call(node).filter((name) => isScriptAttribute(tagName, name, getAttribute.call(node, name))).forEach((name) => removeAttribute.call(node, name));
    });
  }
  function removeMarkupInRaw(contents2) {
    forEachElement(contents2, (node, tagName) => {
      if (RAW.test(tagName) && decode(node.innerHTML).includes("<")) {
        node.remove();
      }
    });
  }
  function removeMarkupInData(contents2) {
    const { getAttribute, getAttributeNames, removeAttribute } = Element.prototype;
    const removeComments = (root) => {
      const walker = document.createTreeWalker(root, NodeFilter.SHOW_COMMENT);
      const comments = [];
      while (walker.nextNode()) {
        comments.push(walker.currentNode);
      }
      comments.forEach((comment) => comment.remove());
    };
    removeComments(contents2);
    forEachElement(contents2, (node) => {
      if (node instanceof HTMLTemplateElement) {
        removeComments(node.content);
      }
      getAttributeNames.call(node).filter((name) => getAttribute.call(node, name).includes("<")).forEach((name) => removeAttribute.call(node, name));
    });
  }
  function disarm(markup, isForbidden, depth = 0) {
    if (isStable(markup, isForbidden)) {
      return markup;
    }
    const marker = createMarker(markup);
    const contents2 = parse(markup.replace(/<(\/?)noscript(?![^\s/>])/gi, `<$1noembed ${marker}`));
    clean(contents2, isForbidden, depth);
    let result = write(contents2, marker);
    if (!isStable(result, isForbidden)) {
      removeMarkupInRaw(contents2);
      result = write(contents2, marker);
    }
    const filtered = prefilter(result);
    if (RAW_TAG.test(result) && !isHarmless(result, isForbidden) || filtered !== result && !isHarmless(filtered, isForbidden)) {
      removeMarkupInRaw(contents2);
      removeMarkupInData(contents2);
      result = write(contents2, marker);
    }
    return result;
  }
  function readFileAsDataURL(file) {
    return $__default.default.Deferred((deferred) => {
      $__default.default.extend(new FileReader(), {
        onload: (event) => {
          const dataURL = event.target.result;
          deferred.resolve(dataURL);
        },
        onerror: (err) => {
          deferred.reject(err);
        }
      }).readAsDataURL(file);
    }).promise();
  }
  function createImage(url) {
    return $__default.default.Deferred((deferred) => {
      const $img = $__default.default("<img>");
      $img.one("load", () => {
        $img.off("error abort");
        deferred.resolve($img);
      }).one("error abort", () => {
        $img.off("load").detach();
        deferred.reject($img);
      }).css({
        display: "none"
      }).appendTo(document.body).attr("src", url);
    }).promise();
  }
  function copy(text) {
    return (" " + text).slice(1);
  }
  function compare(a, b) {
    const max = Math.min(a.length, b.length);
    let start = 0;
    while (start < max && a.charCodeAt(start) === b.charCodeAt(start)) {
      start++;
    }
    let end = 0;
    while (end < max - start && a.charCodeAt(a.length - 1 - end) === b.charCodeAt(b.length - 1 - end)) {
      end++;
    }
    return { start, end };
  }
  function markupLength(node) {
    if (dom.isElement(node)) {
      return node.outerHTML.length;
    }
    const box = document.createElement("div");
    box.appendChild(node.cloneNode());
    return box.innerHTML.length;
  }
  function patch(root, from2, to) {
    const { start, end } = compare(from2, to);
    let parent = root;
    let nodes;
    let first;
    let last2;
    let left = 0;
    let right = 0;
    for (; ; ) {
      nodes = Array.from(parent.childNodes);
      first = 0;
      last2 = nodes.length;
      for (let next2; first < last2 && (next2 = left + markupLength(nodes[first])) <= start; first++) {
        left = next2;
      }
      for (let next2; last2 > first && (next2 = right + markupLength(nodes[last2 - 1])) <= end; last2--) {
        right = next2;
      }
      const node = nodes[first];
      if (last2 - first !== 1 || !dom.isElement(node) || !node.firstChild) {
        break;
      }
      const close = `</${node.tagName}>`.length;
      const open = node.outerHTML.length - node.innerHTML.length - close;
      if (left + open > start || right + close > end) {
        break;
      }
      parent = node;
      left += open;
      right += close;
    }
    while (first > 0 && dom.isText(nodes[first - 1])) {
      left -= markupLength(nodes[--first]);
    }
    while (last2 < nodes.length && dom.isText(nodes[last2])) {
      right -= markupLength(nodes[last2++]);
    }
    const markup = to.slice(left, to.length - right);
    const holder = document.implementation.createHTMLDocument("").importNode(parent, false);
    holder.innerHTML = markup;
    if (holder.innerHTML !== markup) {
      return false;
    }
    holder.childNodes.forEach((node) => parent.insertBefore(document.importNode(node, true), nodes[last2] || null));
    $__default.default(nodes.slice(first, last2)).remove();
    return true;
  }
  class History {
    constructor(context) {
      this.stack = [];
      this.stackOffset = -1;
      this.context = context;
      this.$editable = context.layoutInfo.editable;
      this.editable = this.$editable[0];
      this.contents = "";
      this.recorded = "";
      this.isStepOpen = false;
      this.current = null;
      this.observer = new MutationObserver(() => {
        this.current = null;
      });
      this.observer.observe(this.editable, { attributes: true, characterData: true, childList: true, subtree: true });
    }
    destroy() {
      var _a;
      (_a = this.observer) == null ? void 0 : _a.disconnect();
      this.observer = null;
    }
    /**
     * The current contents. A long document takes a while to serialize, so it is
     * done again only after a change.
     */
    html() {
      if (!this.observer || this.observer.takeRecords().length || this.editable.querySelector("template")) {
        this.current = null;
      }
      if (this.current === null) {
        this.current = this.$editable.html();
      }
      return this.current;
    }
    makeBookmark() {
      const rng = range.create(this.editable);
      if (rng && this.editable.contains(rng.sc) && this.editable.contains(rng.ec)) {
        return rng.bookmark(this.editable);
      }
      return { s: { path: [], offset: 0 }, e: { path: [], offset: 0 } };
    }
    makeSnapshot() {
      return {
        contents: this.html(),
        bookmark: this.makeBookmark()
      };
    }
    applySnapshot(snapshot) {
      if (snapshot.contents !== null) {
        const contents2 = this.html();
        if (contents2 !== snapshot.contents && !(patch(this.editable, contents2, snapshot.contents) && this.html() === snapshot.contents)) {
          this.$editable.html(snapshot.contents);
        }
        this.editable.normalize();
      }
      if (snapshot.bookmark !== null) {
        range.createFromBookmark(this.editable, snapshot.bookmark).select();
      }
    }
    /**
     * Move `contents` to the record before or after the current one.
     */
    cross(step) {
      const { start, length, text } = step;
      step.text = copy(this.contents.slice(start, start + length));
      step.length = text.length;
      this.contents = this.contents.slice(0, start) + text + this.contents.slice(start + length);
    }
    apply() {
      this.applySnapshot({ contents: this.contents, bookmark: this.stack[this.stackOffset].bookmark });
      this.recorded = this.html();
      this.isStepOpen = false;
    }
    /**
    * @method rewind
    * Rewinds the history stack back to the first snapshot taken.
    * Leaves the stack intact, so that "Redo" can still be used.
    */
    rewind() {
      this.recordChanges();
      if (this.stack.length) {
        while (this.stackOffset > 0) {
          this.cross(this.stack[this.stackOffset--]);
        }
        this.apply();
      }
    }
    /**
    *  @method commit
    *  Resets history stack, but keeps current editor's content.
    */
    commit() {
      this.stack = [];
      this.stackOffset = -1;
      this.recordUndo();
    }
    /**
    * @method reset
    * Resets the history stack completely; reverting to an empty editor.
    */
    reset() {
      this.stack = [];
      this.stackOffset = -1;
      this.$editable.html("");
      this.recordUndo();
    }
    /**
     * undo
     */
    undo() {
      this.recordChanges();
      if (this.stackOffset > 0) {
        this.cross(this.stack[this.stackOffset--]);
        this.apply();
      }
    }
    /**
     * redo
     */
    redo() {
      if (this.stack.length - 1 > this.stackOffset) {
        this.cross(this.stack[++this.stackOffset]);
        this.apply();
      }
    }
    /**
     * Create a snapshot if the contents are not yet recorded
     */
    recordChanges() {
      if (this.stack.length && !this.isRecorded()) {
        this.recordUndo();
      }
    }
    /**
     * Start a step, unless one is under way. What changed since the last record
     * was not done by the user, so it gets a record of its own. What changes by
     * other hands during the step cannot be told apart and belongs to it.
     */
    openStep() {
      if (!this.isStepOpen) {
        this.recordChanges();
        this.isStepOpen = true;
      }
    }
    /**
     * Record the result of a command. If it changed nothing, update the last
     * record instead of adding a step that undoes nothing.
     */
    recordCommand() {
      if (this.stack.length && this.isRecorded()) {
        this.stack[this.stackOffset].bookmark = this.makeBookmark();
        this.isStepOpen = false;
      } else {
        this.recordUndo();
      }
    }
    isRecorded() {
      return this.html() === this.recorded;
    }
    /**
     * recorded undo
     */
    recordUndo() {
      const html2 = this.html();
      const step = { start: 0, length: 0, text: "", bookmark: this.makeBookmark() };
      if (this.stack.length) {
        const { start, end } = compare(this.contents, html2);
        step.start = start;
        step.length = html2.length - start - end;
        step.text = copy(this.contents.slice(start, this.contents.length - end));
      }
      this.contents = html2;
      this.recorded = html2;
      this.isStepOpen = false;
      this.stackOffset++;
      if (this.stack.length > this.stackOffset) {
        this.stack = this.stack.slice(0, this.stackOffset);
      }
      this.stack.push(step);
      if (this.stack.length > this.context.options.historyLimit) {
        this.stack.shift();
        this.stackOffset -= 1;
      }
    }
  }
  const BLOCK = /^(?:ADDRESS|ARTICLE|ASIDE|BLOCKQUOTE|CAPTION|CENTER|COL|COLGROUP|D[DLT]|DETAILS|DIALOG|DIR|DIV|FIELDSET|FIGCAPTION|FIGURE|FOOTER|FORM|H[1-6R]|HEADER|HGROUP|LEGEND|LI|MAIN|MENU|NAV|[OU]L|P|PRE|SEARCH|SECTION|SUMMARY|TABLE|T[DHR]|TBODY|TFOOT|THEAD)$/;
  const CONTAINER = /^(?:CAPTION|D[DT]|DETAILS|FIELDSET|FIGCAPTION|FIGURE|FORM|LEGEND|LI|SUMMARY|T[DH])$/;
  const TEXT_BLOCK = /^(?:H[1-6]|P|PRE)$/;
  const FORMAT_BLOCK = /^(?:ADDRESS|ARTICLE|ASIDE|BLOCKQUOTE|D[DLT]|DIV|FOOTER|H[1-6]|HEADER|HGROUP|MAIN|NAV|P|PRE|SECTION)$/;
  const ATOM = /^(?:AUDIO|BUTTON|CANVAS|IFRAME|MATH|METER|OBJECT|PROGRESS|SELECT|SVG|TEXTAREA|VIDEO)$/i;
  const DECORATION = ["text-decoration-line"];
  const TOGGLES$1 = {
    bold: { tag: "b", tags: /^(?:B|STRONG)$/, properties: ["font-weight"], blockProperties: ["font-weight"], on: "bold", off: "normal" },
    italic: { tag: "i", tags: /^(?:I|EM)$/, properties: ["font-style"], blockProperties: ["font-style"], on: "italic", off: "normal" },
    underline: { tag: "u", tags: /^U$/, properties: DECORATION, blockProperties: DECORATION, value: /\bunderline\b/, on: "underline" },
    strikethrough: { tag: "strike", tags: /^(?:S|STRIKE)$/, properties: DECORATION, blockProperties: DECORATION, value: /\bline-through\b/, on: "line-through" },
    superscript: { tag: "sup", tags: /^SU[BP]$/, properties: ["vertical-align"], value: /^(?:super|sub)$/, on: "super" },
    subscript: { tag: "sub", tags: /^SU[BP]$/, properties: ["vertical-align"], value: /^(?:super|sub)$/, on: "sub" }
  };
  const TEXT_PROPERTIES = [
    "color",
    "font",
    "font-family",
    "font-size",
    "font-style",
    "font-variant",
    "font-weight",
    "letter-spacing",
    "text-align",
    "text-decoration-line",
    "text-indent",
    "text-transform",
    "white-space",
    "word-spacing"
  ];
  const EVERYTHING = {
    tags: /^(?:ACRONYM|B|BDO|BIG|CITE|CODE|DFN|EM|FONT|I|INS|KBD|NOBR|Q|S|SAMP|SMALL|STRIKE|STRONG|SU[BP]|TT|U|VAR)$/,
    properties: [...TEXT_PROPERTIES, "background-color", "vertical-align"],
    blockProperties: TEXT_PROPERTIES,
    isTagRemoved: true
  };
  const FONT_SIZE = { properties: ["font-size"], fontAttribute: "size" };
  const LINK = { tags: /^A$/, properties: [], isTagRemoved: true };
  const FONT_ATTRIBUTES = { color: "color", "font-family": "face", "font-size": "size" };
  function isRoot(node) {
    return dom.isElement(node) && node.classList.contains("note-editable");
  }
  function isBlock$2(node) {
    return BLOCK.test(node.nodeName) && !isRoot(node);
  }
  function isLocked(node) {
    return dom.isElement(node) && node.getAttribute("contenteditable") === "false";
  }
  function isLeaf(node) {
    return !node.firstChild || ATOM.test(node.nodeName) || isLocked(node);
  }
  function childrenOf(node) {
    return isLeaf(node) ? [] : lists.from(node.childNodes);
  }
  function firstLeaf(node) {
    return isLeaf(node) ? node : firstLeaf(node.firstChild);
  }
  function lastLeaf$1(node) {
    return isLeaf(node) ? node : lastLeaf$1(node.lastChild);
  }
  function nextLeaf(node) {
    while (!node.nextSibling) {
      node = node.parentNode;
      if (!node || isRoot(node)) {
        return null;
      }
    }
    return firstLeaf(node.nextSibling);
  }
  function someLeaf(node, pred) {
    return isLeaf(node) ? pred(node) : lists.from(node.childNodes).some((child) => someLeaf(child, pred));
  }
  function isContent(leaf) {
    if (!dom.isText(leaf)) {
      return dom.isElement(leaf) && (!!dom.isVoid(leaf) || leaf.hasChildNodes());
    }
    const { parentNode, previousSibling, nextSibling } = leaf;
    return leaf.data !== "" && (/[^ \t\r\n\f]/.test(leaf.data) || !(isBlock$2(parentNode) || isRoot(parentNode)) || !!(previousSibling && !isBlock$2(previousSibling)) || !!(nextSibling && !isBlock$2(nextSibling)));
  }
  function isPhrasing(node) {
    return !isBlock$2(node) && childrenOf(node).every(isPhrasing);
  }
  class Selected {
    constructor(leaves) {
      this.leaves = leaves;
      this.set = new Set(leaves);
    }
    covers(node) {
      return this.set.has(firstLeaf(node)) && this.set.has(lastLeaf$1(node));
    }
    touches(node) {
      return this.set.has(firstLeaf(node)) || this.set.has(lastLeaf$1(node)) || node.contains(this.leaves[0]);
    }
    /** The range around them, for after a command: none of them is ever replaced. */
    toRange() {
      const content = this.leaves.filter((leaf) => isContent(leaf) && leaf.isConnected);
      const first = content[0];
      const last2 = content[content.length - 1];
      return restoreAnchors([{ leaf: first, offset: 0 }, { leaf: last2, offset: dom.isText(last2) ? last2.length : 1 }], first);
    }
  }
  function select(rng) {
    const { sc, so, ec, eo } = rng;
    const locked = dom.ancestor(sc, (node) => dom.isElement(node) && isLeaf(node) && node.hasChildNodes());
    const end = !dom.isText(ec) && eo > 0 ? lastLeaf$1(ec.childNodes[eo - 1]) : ec;
    let leaf;
    if (locked) {
      leaf = locked;
    } else if (dom.isText(sc)) {
      leaf = so < sc.length ? sc : nextLeaf(sc);
    } else {
      leaf = sc.childNodes[so] ? firstLeaf(sc.childNodes[so]) : nextLeaf(lastLeaf$1(sc));
    }
    const leaves = [];
    if (rng.isCollapsed() || leaf && end.compareDocumentPosition(leaf) === Node.DOCUMENT_POSITION_FOLLOWING) {
      return null;
    }
    while (leaf) {
      const isLast = leaf.contains(end);
      if (end.contains(leaf) && !(isLast && eo > 0)) {
        break;
      }
      leaves.push(leaf);
      leaf = isLast ? null : nextLeaf(leaf);
    }
    return leaves.some(isContent) ? new Selected(leaves) : null;
  }
  function declared(node, format) {
    const { style } = node;
    const properties = isBlock$2(node) ? format.blockProperties : format.properties;
    if (!properties || !style || !style.length) {
      return [];
    }
    return properties.map((name) => [name, style.getPropertyValue(name)]).filter(([, value2]) => value2 && (!format.value || format.value.test(value2)));
  }
  function isTagOf(node, format) {
    return !!format.tags && format.tags.test(node.nodeName);
  }
  function hasFontAttribute(node, format) {
    return node.nodeName === "FONT" && !!format.fontAttribute && node.hasAttribute(format.fontAttribute);
  }
  function carries(node, format) {
    return isTagOf(node, format) || hasFontAttribute(node, format) || declared(node, format).length > 0;
  }
  function wrapNodes(nodes, wrapper) {
    const parent = nodes[0].parentNode;
    const next2 = nodes[nodes.length - 1].nextSibling;
    wrapper.append(...nodes);
    parent.insertBefore(wrapper, next2);
    return wrapper;
  }
  function unwrap(el) {
    el.replaceWith(...lists.from(el.childNodes));
  }
  function strip(el, format) {
    declared(el, format).forEach(([name, value2]) => {
      const rest = format.value ? value2.replace(format.value, "").trim() : "";
      if (rest) {
        el.style.setProperty(name, rest);
      } else {
        el.style.removeProperty(name === "text-decoration-line" ? "text-decoration" : name);
      }
    });
    if (el.hasAttribute("style") && !el.style.length) {
      el.removeAttribute("style");
    }
    if (hasFontAttribute(el, format)) {
      el.removeAttribute(format.fontAttribute);
    }
    const isTag = isTagOf(el, format);
    if (isTag && el.attributes.length && !format.isTagRemoved) {
      const span = wrapNodes([el], dom.create("span"));
      lists.from(el.attributes).forEach(({ name, value: value2 }) => span.setAttribute(name, value2));
    }
    if (isTag || /^(?:SPAN|FONT)$/.test(el.nodeName) && !el.attributes.length) {
      unwrap(el);
    }
  }
  function copyFormat(el, format) {
    const copy2 = document.createElement(isTagOf(el, format) || hasFontAttribute(el, format) ? el.nodeName : "span");
    if (hasFontAttribute(el, format)) {
      copy2.setAttribute(format.fontAttribute, el.getAttribute(format.fontAttribute));
    }
    declared(el, format).forEach(([name, value2]) => {
      copy2.style.setProperty(name, format.value ? value2.match(format.value)[0] : value2);
    });
    return copy2;
  }
  function findRuns(nodes, isWhole, runs = []) {
    let run = [];
    const flush = () => {
      if (run.some((node) => someLeaf(node, isContent))) {
        runs.push(run);
      }
      run = [];
    };
    nodes.forEach((node) => {
      if (isWhole(node)) {
        run.push(node);
      } else {
        flush();
        findRuns(childrenOf(node), isWhole, runs);
      }
    });
    flush();
    return runs;
  }
  function pushDown(el, format, selected) {
    const isSplit = isTagOf(el, format) || /^(?:SPAN|FONT)$/.test(el.nodeName);
    (function keepRest(parent) {
      const children = childrenOf(parent);
      const touched = children.filter((child) => selected.touches(child));
      const start = children.indexOf(touched[0]);
      [children.slice(0, start), children.slice(start + touched.length)].forEach((rest, idx) => {
        if (parent !== el || !isSplit) {
          findRuns(rest, isPhrasing).forEach((run) => wrapNodes(run, copyFormat(el, format)));
        } else if (rest.some((node) => someLeaf(node, isContent))) {
          const clone = el.cloneNode(false);
          clone.append(...rest);
          el.parentNode.insertBefore(clone, idx ? el.nextSibling : el);
        }
      });
      touched.filter((child) => !selected.covers(child)).forEach(keepRest);
    })(el);
    strip(el, format);
  }
  function clear(selected, format, isCleared = () => true) {
    const visited = /* @__PURE__ */ new Set();
    const carriers = [];
    selected.leaves.forEach((leaf) => {
      for (let node = leaf.parentNode; !isRoot(node) && !visited.has(node); node = node.parentNode) {
        visited.add(node);
        if (carries(node, format) && isCleared(node)) {
          carriers.push(node);
        }
      }
    });
    const partial = carriers.filter((el) => !selected.covers(el));
    carriers.filter((el) => partial.indexOf(el) < 0).forEach((el) => strip(el, format));
    partial.filter((el) => format !== EVERYTHING || !isBlock$2(el)).sort((a, b) => dom.listAncestor(b).length - dom.listAncestor(a).length).forEach((el) => pushDown(el, format, selected));
  }
  function isSameElement(a, b) {
    return !!a && a.nodeName === b.nodeName && a.cloneNode(false).isEqualNode(b.cloneNode(false));
  }
  function merge(el) {
    const { previousSibling, nextSibling } = el;
    if (isSameElement(previousSibling, el)) {
      el.prepend(...lists.from(previousSibling.childNodes));
      previousSibling.remove();
    }
    if (isSameElement(nextSibling, el)) {
      el.append(...lists.from(nextSibling.childNodes));
      nextSibling.remove();
    }
  }
  function wrap(selected, format, wrapper) {
    const { isReusable, isOuter, isInner, isDone, set } = wrapper;
    const last2 = selected.leaves[selected.leaves.length - 1];
    let root = selected.leaves[0].parentNode;
    while (!root.contains(last2) || !isBlock$2(root) && !isRoot(root) && selected.covers(root)) {
      root = root.parentNode;
    }
    const cache = /* @__PURE__ */ new Map();
    const isWhole = (node) => {
      let result = cache.get(node);
      if (result === void 0) {
        if (isLeaf(node)) {
          result = selected.set.has(node) && !isBlock$2(node) && !isLocked(node);
        } else {
          result = !isBlock$2(node) && !(isOuter && isOuter(node)) && childrenOf(node).every(isWhole);
        }
        cache.set(node, result);
      }
      return result;
    };
    const isMissing = (leaf) => isContent(leaf) && !(isDone && isDone(leaf));
    const wrappers = findRuns(childrenOf(root), isWhole).filter((run) => run.some((node) => someLeaf(node, isMissing))).map((run) => {
      const around = [];
      while (run.length === 1 && !isLeaf(run[0]) && !(isInner && isInner(run[0]))) {
        around.unshift(run[0]);
        run = childrenOf(run[0]);
      }
      const reusable = isReusable ? around.filter(isReusable) : [];
      const reused = reusable.filter(dom.isSpan).pop() || reusable[0];
      const el = reused || document.createElement(wrapper.tag);
      const parent = run[0].parentNode;
      const next2 = run[run.length - 1].nextSibling;
      if (!reused) {
        el.append(...run);
      }
      if (set) {
        set(el);
      }
      lists.from(el.querySelectorAll("*")).filter((node) => carries(node, format) && (format.isTagRemoved || !isTagOf(node, format) || !node.attributes.length)).forEach((node) => strip(node, format));
      if (!reused) {
        parent.insertBefore(el, next2);
      }
      return el;
    });
    if (format !== LINK) {
      wrappers.forEach(merge);
    }
    return wrappers;
  }
  function turnsOn(el, name) {
    const [declaration] = declared(el, TOGGLES$1[name]);
    const value2 = declaration && declaration[1];
    switch (name) {
      case "bold":
        return !value2 || /^bold/.test(value2) || parseInt(value2, 10) >= 600;
      case "italic":
        return !value2 || value2 !== "normal";
      case "superscript":
      case "subscript":
        return value2 ? value2 === TOGGLES$1[name].on : el.nodeName === TOGGLES$1[name].tag.toUpperCase();
      default:
        return true;
    }
  }
  function makeIsOn(name) {
    const format = TOGGLES$1[name];
    const cache = /* @__PURE__ */ new Map();
    const isElementOn = (el) => {
      let result = cache.get(el);
      if (result === void 0) {
        if (format.properties === DECORATION) {
          result = carries(el, format) || format.value.test(getComputedStyle(el).textDecorationLine) || !isRoot(el) && !!el.parentElement && isElementOn(el.parentElement);
        } else {
          const carrier = dom.ancestor(el, (node) => carries(node, format) || isBlock$2(node) || isRoot(node));
          if (carrier && carries(carrier, format)) {
            result = turnsOn(carrier, name);
          } else {
            const { fontWeight, fontStyle } = getComputedStyle(el);
            result = name === "bold" ? parseInt(fontWeight, 10) >= 600 : name === "italic" && fontStyle !== "normal";
          }
        }
        cache.set(el, result);
      }
      return result;
    };
    return (leaf) => isElementOn(leaf.parentElement);
  }
  function isAllOn(selected, name) {
    const content = selected.leaves.filter(isContent);
    const texts = content.filter(dom.isText);
    return (texts.length ? texts : content).every(makeIsOn(name));
  }
  function isOn(rng, name) {
    if (rng.isCollapsed()) {
      return makeIsOn(name)(dom.isText(rng.sc) ? rng.sc : rng.sc.firstChild || rng.sc);
    }
    const selected = select(rng);
    return !!selected && isAllOn(selected, name);
  }
  function toggle(rng, name, isWithCSS) {
    const selected = select(rng.splitText());
    if (!selected) {
      return null;
    }
    const format = TOGGLES$1[name];
    const withStyle = (value2) => ({
      tag: "span",
      set: ({ style }) => {
        const [property] = format.properties;
        const others = format.properties === DECORATION ? style.getPropertyValue(property).replace("none", "") : "";
        style.setProperty(property, `${value2} ${others}`.trim());
      },
      isReusable: () => isWithCSS
    });
    const wasOn = isAllOn(selected, name);
    clear(selected, format, (el) => turnsOn(el, name) === wasOn);
    if (wasOn && format.off && isAllOn(selected, name)) {
      wrap(selected, format, withStyle(format.off));
    } else if (!wasOn && !isAllOn(selected, name)) {
      wrap(selected, format, __spreadProps(__spreadValues({}, isWithCSS ? withStyle(format.on) : { tag: format.tag }), {
        isDone: (leaf) => {
          const isEdge2 = (node) => carries(node, format) || isBlock$2(node) || isRoot(node);
          const el = dom.ancestor(leaf.parentNode, isEdge2);
          return !isBlock$2(el) && carries(el, format);
        },
        // a line takes its position and thickness from the font size of its element
        isOuter: format.properties === DECORATION ? (el) => carries(el, FONT_SIZE) : void 0
      }));
    }
    return selected.toRange();
  }
  function toHex(color) {
    const el = document.createElement("span");
    el.style.color = color;
    if (!el.style.color) {
      return "";
    }
    document.body.appendChild(el);
    const parts = /^rgb\((\d+), (\d+), (\d+)\)$/.exec(getComputedStyle(el).color);
    el.remove();
    return parts && "#" + parts.slice(1).map((part) => ("0" + Number(part).toString(16)).slice(-2)).join("");
  }
  function setStyle(rng, property, value2, isReusable = dom.isSpan) {
    const selected = select(rng.splitText());
    if (!selected) {
      return null;
    }
    const format = { properties: [property], fontAttribute: FONT_ATTRIBUTES[property] };
    clear(selected, format);
    if (value2) {
      wrap(selected, format, {
        tag: "span",
        set: (el) => el.style.setProperty(property, value2),
        isReusable,
        // see toggle()
        isInner: property === "font-size" ? (el) => /^(?:U|S|STRIKE)$/.test(el.nodeName) : void 0
      });
    }
    return selected.toRange();
  }
  function setColor(rng, name, color, isWithCSS) {
    const property = name === "foreColor" ? "color" : "background-color";
    const isReset = /^(?:inherit|initial|unset)$/.test(color) || name === "backColor" && color === "transparent";
    const hex = isReset ? null : toHex(color);
    if (hex === "") {
      return null;
    }
    if (isReset || isWithCSS || name === "backColor" || !hex) {
      return setStyle(rng, property, isReset ? "" : color, () => true);
    }
    const selected = select(rng.splitText());
    if (!selected) {
      return null;
    }
    const format = { properties: [property], fontAttribute: "color" };
    clear(selected, format);
    wrap(selected, format, {
      tag: "font",
      set: (el) => el.setAttribute("color", hex),
      isReusable: (el) => el.nodeName === "FONT"
    });
    return selected.toRange();
  }
  function getPending(rng) {
    const parent = dom.isElement(rng.sc) ? rng.sc : rng.sc.parentNode;
    const isElementColor = (name, value2) => {
      const el = name === "color" ? parent : dom.ancestor(parent, (node) => dom.isElement(node) && !isTransparent(getComputedStyle(node).backgroundColor));
      return isTransparent(value2) || !!el && getComputedStyle(el)[name] === value2;
    };
    const foreColor = document.queryCommandValue("foreColor");
    const backColor = document.queryCommandValue("backColor");
    return [
      ...Object.keys(TOGGLES$1).filter((name) => document.queryCommandState(name) !== isOn(rng, name)).map((name) => [name]),
      ...isElementColor("color", foreColor) ? [] : [["foreColor", foreColor]],
      ...isElementColor("backgroundColor", backColor) ? [] : [["backColor", backColor]]
    ];
  }
  function isTransparent(color) {
    return !color || color === "transparent" || /^rgba.*, 0\)$/.test(color);
  }
  function removeFormat(rng) {
    const selected = select(rng.splitText());
    if (selected) {
      clear(selected, EVERYTHING);
    }
    return selected && selected.toRange();
  }
  function wrapWithLink(rng) {
    const selected = select(rng.splitText());
    if (!selected || !selected.leaves.some((leaf) => dom.isText(leaf) && isContent(leaf))) {
      return [];
    }
    clear(selected, LINK, (el) => !selected.covers(el));
    return wrap(selected, LINK, {
      tag: "a",
      isReusable: dom.isAnchor,
      isDone: (leaf) => !dom.isText(leaf)
    });
  }
  function findLines(rng) {
    var _a;
    let leaves;
    if (rng.isCollapsed()) {
      const { sc, so } = rng;
      if ((isRoot(sc) || isBlock$2(sc) && !dom.isVoid(sc)) && !sc.firstChild) {
        sc.appendChild(dom.create("br"));
      }
      leaves = [sc.childNodes[so] ? firstLeaf(sc.childNodes[so]) : lastLeaf$1(sc)];
    } else {
      leaves = ((_a = select(rng)) == null ? void 0 : _a.leaves.filter(isContent)) || [];
    }
    const selected = new Set(leaves);
    const visited = /* @__PURE__ */ new Set();
    const result = [];
    leaves.forEach((leaf) => {
      let node = leaf;
      if (isBlock$2(leaf)) {
        if (!dom.isVoid(leaf) && !leaf.firstChild) {
          result.push({ parent: leaf, nodes: [], before: [], after: [], isAlone: true });
        }
        return;
      }
      while (!isBlock$2(node.parentNode) && !isRoot(node.parentNode) && isPhrasing(node.parentNode)) {
        node = node.parentNode;
      }
      if (visited.has(node)) {
        return;
      }
      const isText2 = (sibling2) => isPhrasing(sibling2) && (!isLeaf(sibling2) || isContent(sibling2) || sibling2.nodeType === Node.COMMENT_NODE);
      const siblings = childrenOf(node.parentNode);
      const index = siblings.indexOf(node);
      let start = index;
      while (start > 0 && isText2(siblings[start - 1])) {
        start--;
      }
      let end = index + 1;
      while (end < siblings.length && isText2(siblings[end])) {
        end++;
      }
      const lines = [[]];
      siblings.slice(start, end).forEach((sibling2) => {
        visited.add(sibling2);
        if (dom.isBR(lists.last(lines[lines.length - 1]))) {
          lines.push([]);
        }
        lines[lines.length - 1].push(sibling2);
      });
      const isTouched = lines.map((line) => line.some((sibling2) => someLeaf(sibling2, (child) => selected.has(child))));
      const first = isTouched.indexOf(true);
      const last2 = isTouched.lastIndexOf(true) + 1;
      result.push({
        parent: node.parentNode,
        before: [].concat(...lines.slice(0, first)),
        nodes: [].concat(...lines.slice(first, last2)),
        after: [].concat(...lines.slice(last2)),
        isAlone: siblings.every((sibling2, idx) => idx >= start && idx < end || !someLeaf(sibling2, isContent))
      });
    });
    return result;
  }
  function anchorsOf({ sc, so, ec, eo }) {
    const toAnchor = (node, offset, isEnd) => {
      if (dom.isText(node)) {
        return { leaf: node, offset };
      }
      const child = isEnd ? node.childNodes[offset - 1] : node.childNodes[offset];
      if (child) {
        const leaf2 = isEnd ? lastLeaf$1(child) : firstLeaf(child);
        return { leaf: leaf2, offset: isEnd ? dom.isText(leaf2) ? leaf2.length : 1 : 0 };
      }
      const leaf = isEnd ? firstLeaf(node) : lastLeaf$1(node);
      return { leaf, offset: isEnd ? 0 : dom.isText(leaf) ? leaf.length : 1 };
    };
    const start = toAnchor(sc, so, false);
    return [start, sc === ec && so === eo ? start : toAnchor(ec, eo, true)];
  }
  function restoreAnchors(anchors, fallback) {
    const [start, end] = anchors.map(({ leaf, offset }) => {
      if (!leaf.isConnected) {
        return [fallback, 0];
      }
      return dom.isText(leaf) ? [leaf, offset] : [leaf.parentNode, dom.position(leaf) + offset];
    });
    return range.create(...start, ...end);
  }
  function replaceNewlines(pre, anchors) {
    dom.listDescendant(pre, dom.isText).forEach((text) => {
      for (let idx = text.data.indexOf("\n"); idx >= 0; idx = text.data.indexOf("\n")) {
        const rest = text.splitText(idx + 1);
        text.deleteData(idx, 1);
        text.parentNode.insertBefore(dom.create("br"), rest);
        anchors.filter(({ leaf, offset }) => leaf === text && offset > idx).forEach((anchor) => {
          anchor.leaf = rest;
          anchor.offset -= idx + 1;
        });
        text = rest;
      }
    });
  }
  function dropBreak(nodes) {
    const last2 = lists.last(nodes);
    if (nodes.length > 1 && dom.isBR(last2)) {
      last2.remove();
    }
  }
  function formatBlock(rng, tagName) {
    const name = tagName.replace(/^<|>$/g, "").toUpperCase();
    if (!FORMAT_BLOCK.test(name)) {
      return null;
    }
    const lines = findLines(rng);
    const anchors = anchorsOf(rng);
    let previous = null;
    let changed = null;
    lines.forEach(({ parent, nodes, before, after, isAlone }) => {
      const isReplaced = isAlone && isBlock$2(parent) && !CONTAINER.test(parent.nodeName);
      if (isReplaced && parent.nodeName === name) {
        previous = null;
        return;
      }
      let block = document.createElement(name);
      if (isReplaced) {
        if (dom.isPre(parent)) {
          replaceNewlines(parent, anchors);
          nodes = childrenOf(parent);
          before = after = [];
        }
        if (parent.style.length) {
          block.style.cssText = parent.style.cssText;
        }
        if (before.length) {
          const clone = parent.cloneNode(false);
          clone.append(...before);
          parent.parentNode.insertBefore(clone, parent);
        }
        const container = parent.parentNode;
        const next2 = after.length ? parent : parent.nextSibling;
        if (!after.length) {
          parent.remove();
        }
        block.append(...nodes);
        container.insertBefore(block, next2);
      } else {
        wrapNodes(nodes.length ? nodes : [parent.appendChild(dom.create("br"))], block);
      }
      dropBreak(before);
      if (after.length) {
        dropBreak(nodes);
      }
      let sibling2 = previous && previous.nextSibling;
      while (sibling2 && sibling2 !== block && !someLeaf(sibling2, isContent)) {
        sibling2 = sibling2.nextSibling;
      }
      if (previous && sibling2 === block && /^(?:PRE|BLOCKQUOTE)$/.test(name)) {
        if (!dom.isBR(previous.lastChild)) {
          previous.appendChild(dom.create("br"));
        }
        previous.append(...nodes);
        block.remove();
        block = previous;
      }
      previous = changed = block;
    });
    return changed && restoreAnchors(anchors, changed);
  }
  function justify(rng, align) {
    const anchors = anchorsOf(rng);
    findLines(rng).forEach(({ parent, nodes, before, after, isAlone }) => {
      const { textAlign, direction } = getComputedStyle(parent);
      const [start, end] = direction === "rtl" ? ["right", "left"] : ["left", "right"];
      const current = textAlign.replace(/^-(?:webkit|moz)-/, "").replace(/^(?:start|auto)$/, start).replace("end", end);
      if (current === align) {
        return;
      }
      let block = parent;
      if (!isBlock$2(parent) || !isAlone || (before.length || after.length) && !TEXT_BLOCK.test(parent.nodeName)) {
        block = wrapNodes(nodes, dom.create("div"));
        dropBreak(before);
        if (after.length) {
          dropBreak(nodes);
        }
      }
      block.removeAttribute("align");
      block.style.textAlign = align;
    });
    return restoreAnchors(anchors, rng.sc);
  }
  function mergeTexts(rng, root) {
    const native = rng.nativeRange();
    root.normalize();
    return range.create(native.startContainer, native.startOffset, native.endContainer, native.endOffset);
  }
  function unlink(anchor) {
    const selected = select(range.createFromNode(anchor));
    if (anchor.style.length) {
      wrapNodes([anchor], dom.create("span")).style.cssText = anchor.style.cssText;
    }
    const { parentNode } = anchor;
    const offset = dom.position(anchor);
    unwrap(anchor);
    return selected ? selected.toRange() : range.create(parentNode, offset);
  }
  function blockOf$1(node) {
    return dom.ancestor(node, (parent) => isBlock$2(parent) || isRoot(parent));
  }
  function listDeclarations({ style }) {
    return lists.from(style).map((name) => [name, `${name}: ${style.getPropertyValue(name)}`]);
  }
  function watchJoin(target) {
    const from2 = blockOf$1(target.startContainer);
    const moved = blockOf$1(target.endContainer);
    if (!from2 || !moved || from2 === moved) {
      return null;
    }
    const known = /* @__PURE__ */ new Set();
    [from2, moved].forEach((block) => {
      lists.from(block.querySelectorAll("[style]")).forEach((el) => {
        listDeclarations(el).forEach(([, declaration]) => known.add(declaration));
      });
    });
    for (let node = moved; !isRoot(node); node = node.parentNode) {
      listDeclarations(node).forEach(([name]) => known.add(name));
    }
    return () => {
      const rng = range.create();
      const block = rng && blockOf$1(rng.sc);
      if (!block) {
        return;
      }
      const anchors = anchorsOf(rng);
      let isChanged = false;
      lists.from(block.querySelectorAll("[style]")).forEach((el) => {
        const added = listDeclarations(el).filter(([name, declaration]) => !known.has(name) && !known.has(declaration));
        if (added.length) {
          isChanged = true;
          strip(el, { properties: added.map(([name]) => name) });
        }
      });
      if (isChanged) {
        restoreAnchors(anchors, block).select();
      }
    };
  }
  class Style {
    /**
     * @method jQueryCSS
     *
     * [workaround] for old jQuery
     * passing an array of style properties to .css()
     * will result in an object of property-value pairs.
     * (compability with version < 1.9)
     *
     * @private
     * @param  {jQuery} $obj
     * @param  {Array} propertyNames - An array of one or more CSS properties.
     * @return {Object}
     */
    jQueryCSS($obj, propertyNames) {
      const result = {};
      $__default.default.each(propertyNames, (idx, propertyName) => {
        result[propertyName] = $obj.css(propertyName);
      });
      return result;
    }
    /**
     * returns style object from node
     *
     * @param {jQuery} $node
     * @return {Object}
     */
    fromNode($node) {
      const properties = ["font-family", "font-size", "text-align", "list-style-type", "line-height"];
      const styleInfo = this.jQueryCSS($node, properties) || {};
      const inlineSize = $node[0].style.fontSize;
      const fontSize = /^[\d.]+[a-z%]+$/.test(inlineSize) ? inlineSize : styleInfo["font-size"];
      styleInfo["font-size"] = Math.round(parseFloat(fontSize) * 1e3) / 1e3;
      styleInfo["font-size-unit"] = fontSize.match(/[a-z%]+$/);
      return styleInfo;
    }
    /**
     * paragraph level style
     *
     * @param {WrappedRange} rng
     * @param {Object} styleInfo
     */
    stylePara(rng, styleInfo) {
      $__default.default.each(rng.nodes(dom.isPara, {
        includeAncestor: true
      }), (idx, para) => {
        $__default.default(para).css(styleInfo);
      });
    }
    /**
     * insert and returns styleNodes on range.
     *
     * @param {WrappedRange} rng
     * @param {Object} [options] - options for styleNodes
     * @param {String} [options.nodeName] - default: `SPAN`
     * @param {Boolean} [options.expandClosestSibling] - default: `false`
     * @param {Boolean} [options.onlyPartialContains] - default: `false`
     * @return {Node[]}
     */
    styleNodes(rng, options) {
      rng = rng.splitText();
      const nodeName = options && options.nodeName || "SPAN";
      const expandClosestSibling = !!(options && options.expandClosestSibling);
      const onlyPartialContains = !!(options && options.onlyPartialContains);
      if (rng.isCollapsed()) {
        return [rng.insertNode(dom.create(nodeName))];
      }
      let pred = dom.makePredByNodeName(nodeName);
      const nodes = rng.nodes(dom.isText, {
        fullyContains: true
      }).map((text) => {
        return dom.singleChildAncestor(text, pred) || dom.wrap(text, nodeName);
      });
      if (expandClosestSibling) {
        if (onlyPartialContains) {
          const nodesInRange = rng.nodes();
          pred = func.and(pred, (node) => {
            return lists.contains(nodesInRange, node);
          });
        }
        return nodes.map((node) => {
          const siblings = dom.withClosestSiblings(node, pred);
          const head2 = lists.head(siblings);
          const tails = lists.tail(siblings);
          $__default.default.each(tails, (idx, elem) => {
            dom.appendChildNodes(head2, lists.from(elem.childNodes));
            dom.remove(elem);
          });
          return lists.head(siblings);
        });
      } else {
        return nodes;
      }
    }
    /**
     * get current style on cursor
     *
     * @param {WrappedRange} rng
     * @return {Object} - object contains style properties.
     */
    current(rng) {
      const $cont = $__default.default(!dom.isElement(rng.sc) ? rng.sc.parentNode : rng.sc);
      let styleInfo = this.fromNode($cont);
      const isOn$1 = (name) => rng.isCollapsed() ? document.queryCommandState(name) : isOn(rng, name);
      try {
        styleInfo = $__default.default.extend(styleInfo, {
          "font-bold": isOn$1("bold") ? "bold" : "normal",
          "font-italic": isOn$1("italic") ? "italic" : "normal",
          "font-underline": isOn$1("underline") ? "underline" : "normal",
          "font-subscript": isOn$1("subscript") ? "subscript" : "normal",
          "font-superscript": isOn$1("superscript") ? "superscript" : "normal",
          "font-strikethrough": isOn$1("strikethrough") ? "strikethrough" : "normal"
        });
      } catch (e) {
      }
      if (!rng.isOnList()) {
        styleInfo["list-style"] = "none";
      } else {
        const orderedTypes = ["circle", "disc", "disc-leading-zero", "square"];
        const isUnordered = orderedTypes.indexOf(styleInfo["list-style-type"]) > -1;
        styleInfo["list-style"] = isUnordered ? "unordered" : "ordered";
      }
      const para = dom.ancestor(rng.sc, dom.isPara);
      if (para && para.style["line-height"]) {
        styleInfo["line-height"] = para.style.lineHeight;
      } else {
        const lineHeight = parseFloat(styleInfo["line-height"]) / parseFloat($cont.css("font-size"));
        styleInfo["line-height"] = lineHeight.toFixed(1);
      }
      styleInfo.anchor = rng.isOnAnchor() && dom.ancestor(rng.sc, dom.isAnchor);
      styleInfo.ancestors = dom.listAncestor(rng.sc, dom.isEditable);
      styleInfo.range = rng;
      return styleInfo;
    }
  }
  const BLOCKS = "address,article,aside,blockquote,caption,colgroup,dd,details,dialog,div,dl,dt,fieldset,figcaption,figure,footer,form,h1,h2,h3,h4,h5,h6,header,hr,li,main,menu,nav,ol,p,pre,section,summary,table,tbody,td,tfoot,th,thead,tr,ul";
  const STRICT_PARENTS = "colgroup,dl,menu,ol,table,tbody,tfoot,thead,tr,ul";
  function isBlock$1(node) {
    return dom.isElement(node) && (node.matches(BLOCKS) || !!node.querySelector(BLOCKS));
  }
  function isLeafPara(node) {
    return dom.isPurePara(node) && !node.querySelector(BLOCKS);
  }
  function isBlank$1(node) {
    return node.nodeType === Node.COMMENT_NODE || dom.isText(node) && /^[ \t\r\n\f]*$/.test(node.data);
  }
  function contents(node) {
    return lists.from(node.childNodes).filter((child) => !isBlank$1(child));
  }
  function trim(nodes) {
    const all2 = lists.from(nodes);
    const visible = all2.filter((node) => !isBlank$1(node));
    return visible.length ? all2.slice(all2.indexOf(visible[0]), all2.indexOf(lists.last(visible)) + 1) : [];
  }
  function withTextStyle(nodes, elements, target) {
    const span = dom.create("span");
    elements.forEach(({ style }) => lists.from(style).filter((name) => /^(?:color|font|letter-spacing|text-(?:decoration|transform)|word-spacing)/.test(name)).forEach((name) => span.style.setProperty(name, style.getPropertyValue(name))));
    if (!span.style.length || span.style.cssText === target.style.cssText) {
      return nodes;
    }
    move(nodes, span);
    return [span];
  }
  function previousContent(node) {
    let previous = node.previousSibling;
    while (previous && isBlank$1(previous)) {
      previous = previous.previousSibling;
    }
    return previous;
  }
  function followingSiblings(node) {
    return dom.listNext(node.nextSibling);
  }
  function move(nodes, parent, before = null) {
    lists.from(nodes).forEach((node) => parent.insertBefore(node, before));
  }
  function removeIfBlank(node) {
    if (!contents(node).length) {
      dom.remove(node, true);
    }
  }
  function itemOf(node) {
    const element = dom.isElement(node) ? node : node.parentElement;
    const ancestor2 = element && element.closest("li,td,th,caption,blockquote,.note-editable");
    return dom.isLi(ancestor2) ? ancestor2 : null;
  }
  function isAtStart(point, block) {
    let { node, offset } = point;
    if (dom.isText(node) && !/^[ \t\r\n\f]*$/.test(node.data.slice(0, offset))) {
      return false;
    }
    if (dom.isText(node)) {
      offset = 0;
    }
    while (lists.from(node.childNodes).slice(0, offset).every(isBlank$1)) {
      if (node === block) {
        return true;
      }
      offset = dom.position(node);
      node = node.parentNode;
    }
    return false;
  }
  function addAttributes(element, from2, except = []) {
    lists.from(from2.attributes).forEach(({ name, value: value2 }) => {
      if (name === "style") {
        element.style.cssText = from2.style.cssText + element.style.cssText;
        removeMarkerStyle(element);
      } else if (name === "class") {
        element.className = lists.unique((value2 + " " + element.className).split(/\s+/).filter(Boolean)).join(" ");
      } else if (!lists.contains(except, name) && !element.hasAttribute(name)) {
        element.setAttribute(name, value2);
      }
    });
  }
  function removeMarkerStyle(element) {
    if (element.style.listStyleType) {
      element.style.removeProperty("list-style-type");
      if (!element.style.length) {
        element.removeAttribute("style");
      }
    }
  }
  function toItem(para) {
    const item = dom.create("LI");
    addAttributes(item, para);
    move(para.childNodes, item);
    dom.remove(para, true);
    return item;
  }
  function convertList(list, listName) {
    const newList = dom.create(listName);
    addAttributes(newList, list, ["type", "start", "reversed"]);
    move(list.childNodes, newList);
    lists.from(newList.children).filter(dom.isLi).forEach(removeMarkerStyle);
    list.parentNode.replaceChild(newList, list);
  }
  function splitListAfter(item) {
    const rest = followingSiblings(item);
    if (rest.every(isBlank$1)) {
      return null;
    }
    const list = item.parentNode.cloneNode(false);
    list.removeAttribute("id");
    list.removeAttribute("start");
    move(rest, list);
    return list;
  }
  function appendList(item, list) {
    const last2 = lists.last(contents(item));
    if (dom.isList(last2) && last2.nodeName === list.nodeName) {
      move(list.childNodes, last2);
      dom.remove(list, true);
    } else {
      dom.appendChildNodes(item, [list]);
    }
  }
  function wrapText(node) {
    let first = node;
    let last2 = node;
    while (first.previousSibling && !isBlock$1(first.previousSibling)) {
      first = first.previousSibling;
    }
    while (last2.nextSibling && !isBlock$1(last2.nextSibling)) {
      last2 = last2.nextSibling;
    }
    while (isBlank$1(first)) {
      first = first.nextSibling;
    }
    while (isBlank$1(last2)) {
      last2 = last2.previousSibling;
    }
    const para = dom.create("P");
    const nodes = dom.listNext(first, (next2) => next2 === last2).concat(last2);
    first.parentNode.insertBefore(para, first);
    move(nodes, para);
    return para;
  }
  function blockOf(leaf) {
    const parent = leaf.parentNode;
    if (isBlank$1(leaf) && (!dom.isText(leaf) || isBlock$1(leaf.previousSibling) || isBlock$1(leaf.nextSibling) || parent.matches(STRICT_PARENTS))) {
      return null;
    }
    if (dom.isElement(leaf) && leaf.matches(BLOCKS) && !dom.isPara(leaf)) {
      return dom.isCell(leaf) ? leaf.appendChild(dom.create("P")) : null;
    }
    const item = itemOf(leaf);
    if (item) {
      if (!dom.isList(item.parentNode)) {
        const list = dom.create("UL");
        const items = dom.listNext(item, (next2) => !dom.isLi(next2) && !isBlank$1(next2));
        item.parentNode.insertBefore(list, item);
        move(items, list);
      }
      return item;
    }
    let node = leaf;
    while (!isBlock$1(node) && !isBlock$1(node.parentNode)) {
      node = node.parentNode;
    }
    if (isLeafPara(node)) {
      return node;
    }
    if (isLeafPara(node.parentNode) && !dom.isEditable(node.parentNode)) {
      return node.parentNode;
    }
    return isBlank$1(node) || node.parentNode.matches(STRICT_PARENTS) ? null : wrapText(node);
  }
  function leafAt({ node, offset }, isBefore) {
    while (node.firstChild) {
      const isLast = offset > 0 && (isBefore || offset === node.childNodes.length);
      node = node.childNodes[isLast ? offset - 1 : offset];
      offset = isLast ? dom.nodeLength(node) || (dom.isText(node) ? 0 : 1) : 0;
    }
    return { node, offset };
  }
  function selectedBlocks(editable2) {
    let rng = range.create(editable2);
    if (rng.isCollapsed() && dom.isBodyContainer(rng.sc) && dom.isEmpty(rng.sc)) {
      rng.sc.innerHTML = dom.emptyPara;
      rng = range.create(rng.sc.firstChild, 0);
    }
    rng = rng.normalize();
    const isCollapsed = rng.isCollapsed();
    let start = leafAt(rng.getStartPoint());
    let end = isCollapsed ? start : leafAt(rng.getEndPoint(), true);
    if (end.node.compareDocumentPosition(start.node) & Node.DOCUMENT_POSITION_FOLLOWING) {
      end = start;
    }
    const leaves = [];
    const root = start.node.parentElement && start.node.parentElement.closest(".note-editable") || document.body;
    const walker = document.createTreeWalker(root);
    walker.currentNode = start.node;
    for (let node = start.node; node; node = node === end.node ? null : walker.nextNode()) {
      const isBehind2 = node === end.node && node !== start.node && end.offset === 0 && (dom.isText(node) || dom.isVoid(node) && !dom.isBR(node));
      if (!node.firstChild && !isBehind2) {
        leaves.push(node);
      }
    }
    const inBlocks = leaves.map((leaf) => ({ leaf, block: blockOf(leaf) })).filter(({ block }) => block);
    const blocks = lists.unique(inBlocks.map(({ block }) => block));
    blocks.filter((block) => !block.firstChild).forEach((block) => block.appendChild(dom.create("BR")));
    const [head2, last2] = [lists.head(inBlocks), lists.last(inBlocks)];
    if (head2 && head2.leaf !== start.node) {
      start = { node: head2.leaf, offset: 0 };
    }
    if (isCollapsed) {
      end = start;
    } else if (last2 && last2.leaf !== end.node && isBlank$1(end.node)) {
      end = { node: last2.leaf, offset: dom.nodeLength(last2.leaf) || 1 };
    }
    const [from2, to] = [start, end].map(({ node, offset }) => ({ node: node.firstChild || node, offset }));
    const locate = ({ node, offset }) => dom.isText(node) ? { node, offset } : { node: node.parentNode, offset: dom.position(node) + (offset ? 1 : 0) };
    return {
      blocks,
      restore() {
        if (from2.node.isConnected && to.node.isConnected) {
          const [first, second] = [locate(from2), locate(to)];
          range.create(first.node, first.offset, second.node, second.offset).select();
        }
      }
    };
  }
  function outermost(items) {
    const all2 = new Set(items);
    return items.filter((item) => !dom.ancestor(item.parentNode, (node) => all2.has(node)));
  }
  function rootListOf(item) {
    let list = item.parentNode;
    while (dom.isLi(list.parentNode) || dom.isList(list.parentNode)) {
      list = list.parentNode;
    }
    return list;
  }
  function addMargin(paras, add) {
    $__default.default.each(paras, (idx, para) => {
      $__default.default(para).css("marginLeft", (idx2, val) => add(parseInt(val, 10) || 0));
    });
  }
  class Bullet {
    /**
     * toggle ordered list
     */
    insertOrderedList(editable2) {
      this.toggleList("OL", editable2);
    }
    /**
     * toggle unordered list
     */
    insertUnorderedList(editable2) {
      this.toggleList("UL", editable2);
    }
    /**
     * Indent. An item without one before it has nothing to be nested into. It
     * stays, and so do the ones selected with it in the same list, as their
     * levels would no longer match.
     */
    indent(editable2) {
      const { blocks, restore } = selectedBlocks(editable2);
      const items = outermost(blocks.filter(dom.isLi));
      const fixedLists = new Set(items.filter((item) => !item.previousElementSibling).map(rootListOf));
      items.filter((item) => !fixedLists.has(rootListOf(item))).forEach((item) => this.indentItem(item));
      addMargin(blocks.filter(dom.isPurePara), (margin) => margin + 25);
      restore();
    }
    /**
     * outdent
     */
    outdent(editable2) {
      const { blocks, restore } = selectedBlocks(editable2);
      const runs = lists.clusterBy(outermost(blocks.filter(dom.isLi)), (previous, item) => item.previousElementSibling === previous && dom.isLi(item.parentNode.parentNode));
      runs.forEach((run) => this.outdentItem(run[0], run));
      addMargin(blocks.filter(dom.isPurePara), (margin) => margin > 25 ? margin - 25 : "");
      restore();
    }
    /**
     * toggle list
     *
     * @param {String} listName - OL or UL
     */
    toggleList(listName, editable2) {
      const { blocks, restore } = selectedBlocks(editable2);
      const items = blocks.filter((block) => dom.isLi(block));
      const paras = blocks.filter(dom.isPurePara);
      const otherLists = lists.unique(items.map((item) => item.parentNode)).filter((list) => list.nodeName !== listName);
      if (paras.length || otherLists.length) {
        otherLists.forEach((list) => convertList(list, listName));
        this.wrapList(paras, listName);
      } else {
        items.forEach((item) => {
          while (dom.isLi(item) && item.parentNode) {
            item = this.outdentItem(item);
          }
        });
      }
      restore();
    }
    /**
     * Turn the paragraphs into items, in a list for each run of them.
     */
    wrapList(paras, listName) {
      const runs = [];
      paras.forEach((para) => {
        const run = lists.last(runs);
        if (run && previousContent(para) === lists.last(run)) {
          run.push(para);
        } else {
          runs.push([para]);
        }
      });
      runs.forEach((run) => {
        const isSameList = (node) => dom.isList(node) && node.nodeName === listName;
        const last2 = lists.last(run);
        const previous = run[0].previousSibling;
        const next2 = last2.nextSibling;
        const list = isSameList(previous) ? previous : dom.insertAfter(dom.create(listName), last2);
        run.forEach((para) => list.appendChild(toItem(para)));
        if (isSameList(next2)) {
          move(next2.childNodes, list);
          dom.remove(next2, true);
        }
      });
    }
    /**
     * Move the item to the end of the previous one, which has to exist.
     */
    indentItem(item) {
      const previous = item.previousElementSibling;
      if (dom.isList(previous)) {
        if (dom.isLi(previous.previousElementSibling)) {
          previous.previousElementSibling.appendChild(previous);
        }
        previous.appendChild(item);
        return;
      }
      let sublist = lists.last(contents(previous));
      if (!dom.isList(sublist)) {
        sublist = dom.create(item.parentNode.nodeName);
        dom.appendChildNodes(previous, [sublist]);
      }
      sublist.appendChild(item);
    }
    /**
     * Move the item one level up, or out of the list if it is on the first. What
     * follows the item stays behind it and, if possible, on its level.
     *
     * @param {HTMLElement} item
     * @param {HTMLElement[]} [run] - the nested items from it on that move at once
     * @return {HTMLElement} the item, or the paragraph that it became
     */
    outdentItem(item, run = [item]) {
      const list = item.parentNode;
      const parent = list.parentNode;
      const isFirst = !previousContent(item) && !dom.isLi(parent) && !dom.isList(parent);
      const rest = isFirst ? item.nextElementSibling && list : splitListAfter(lists.last(run));
      if (dom.isLi(parent)) {
        const last2 = lists.last(run);
        const tail2 = followingSiblings(list);
        if (rest) {
          appendList(last2, rest);
        }
        if (!tail2.every(isBlank$1)) {
          if (!isBlock$1(lists.last(contents(last2))) && !isBlock$1(tail2.filter((node) => !isBlank$1(node))[0])) {
            last2.appendChild(dom.create("BR"));
          }
          move(tail2, last2);
        }
        move(run, parent.parentNode, parent.nextSibling);
        removeIfBlank(list);
        removeIfBlank(parent);
        return item;
      }
      if (dom.isList(parent)) {
        dom.insertAfter(item, list);
        if (rest) {
          dom.insertAfter(rest, item);
        }
        removeIfBlank(list);
        return item;
      }
      const next2 = isFirst ? list : list.nextSibling;
      const nodes = this.unwrapItem(item);
      move(nodes, parent, next2);
      dom.remove(item, true);
      if (rest) {
        const last2 = lists.last(nodes);
        if (dom.isList(last2) && last2.nodeName === rest.nodeName) {
          move(last2.childNodes, rest, rest.firstChild);
          dom.remove(last2, true);
        }
        if (!isFirst) {
          parent.insertBefore(rest, next2);
        }
      }
      removeIfBlank(list);
      return nodes[0];
    }
    /**
     * Take the contents out of an item: its text as paragraphs, and its blocks.
     */
    unwrapItem(item) {
      contents(item).forEach((node) => {
        if (node.parentNode === item && !isBlock$1(node)) {
          wrapText(node);
        }
      });
      const nodes = contents(item);
      if (nodes.every((node) => dom.isList(node))) {
        nodes.unshift($__default.default(dom.emptyPara)[0]);
      }
      nodes.filter(dom.isPurePara).forEach((para, idx) => {
        addAttributes(para, item, ["value", "type"].concat(idx ? "id" : []));
      });
      return nodes;
    }
    /**
     * Leave an empty item, or an empty paragraph at the end of an item, as Enter
     * does.
     *
     * @param {Node} para - item or paragraph
     * @return {HTMLElement|null} where the caret goes, null if there is no such item
     */
    leaveItem(para) {
      const item = itemOf(para);
      const children = item ? contents(item) : [];
      if (!item || !dom.isList(item.parentNode) || para.textContent.replace(/[ \t\r\n\f]/g, "")) {
        return null;
      }
      const leaves = dom.listDescendant(para, (node) => !node.firstChild && !isBlank$1(node));
      if (leaves.filter(dom.isBR).length > 1 || leaves.some((node) => dom.isVoid(node) && !dom.isBR(node)) || para.querySelector(BLOCKS + ",svg,canvas,object,math,select,textarea")) {
        return null;
      }
      if (para === item || children.length === 1 && children[0] === para) {
        return this.outdentItem(item);
      }
      if (para.parentNode !== item || children[0] === para || lists.last(children.filter((node) => !dom.isList(node))) !== para) {
        return null;
      }
      const newItem = item.cloneNode(false);
      newItem.removeAttribute("id");
      newItem.removeAttribute("value");
      move([para].concat(followingSiblings(para)), newItem);
      return dom.insertAfter(newItem, item);
    }
    /**
     * Whether the caret is at the start of an item
     */
    isAtItemStart(rng) {
      const item = rng.isCollapsed() && itemOf(rng.sc);
      return !!item && dom.isList(item.parentNode) && isAtStart({ node: rng.sc, offset: rng.so }, item);
    }
    /**
     * How to join the item at the caret with the line before it in the list, as
     * Backspace does. Firefox loses the caret or does nothing, and the others
     * leave an empty item with the sublist.
     *
     * @return {Function|null} null if it is left to the browser
     */
    getJoin(rng) {
      if (!this.isAtItemStart(rng)) {
        return null;
      }
      const item = itemOf(rng.sc);
      const list = item.parentNode;
      const parent = list.parentNode;
      const previous = item.previousElementSibling;
      const children = contents(item);
      const sublists = children.filter((node) => dom.isList(node));
      const end = children[children.length - sublists.length];
      const text = trim(lists.from(item.childNodes).slice(0, end ? dom.position(end) : void 0));
      if (!previous && !dom.isLi(parent)) {
        const isEmpty2 = !sublists.length && text.length < 2 && text.every((node) => dom.isBR(node));
        const isFirst = !previousContent(list) && (dom.isEditable(parent) || dom.isCell(parent));
        return isEmpty2 && isFirst ? () => range.create(this.outdentItem(item), 0).select() : null;
      }
      const para = text.length === 1 && isLeafPara(text[0]) ? text[0] : null;
      let source = para ? trim(para.childNodes) : text;
      if (source.some(isBlock$1)) {
        return null;
      }
      let container = previous || parent;
      let before = previous ? null : list;
      let last2 = previous ? lists.last(contents(previous)) : previousContent(list);
      while (previous && (dom.isList(container) || dom.isList(last2))) {
        const next2 = dom.isList(container) ? last2 : last2.lastElementChild;
        if (!next2) {
          return null;
        }
        container = next2;
        last2 = lists.last(contents(container));
      }
      if (isLeafPara(last2)) {
        container = last2;
        before = null;
        last2 = lists.last(contents(container));
      }
      if (isBlock$1(last2)) {
        return null;
      }
      return () => {
        if (dom.isBR(last2)) {
          const br = last2;
          last2 = previousContent(br);
          dom.remove(br, true);
        }
        if (dom.isText(last2)) {
          last2.data = last2.data.replace(/[ \t]*[\r\n][ \t\r\n]*$/, "");
        }
        if (!last2 || source.length !== 1 || !dom.isBR(source[0])) {
          source = withTextStyle(source, para ? [item, para] : [item], container);
          move(source, container, before);
        }
        sublists.forEach((sublist) => {
          if (dom.isLi(previous)) {
            appendList(previous, sublist);
          } else {
            move(sublist.childNodes, previous || list, previous ? null : item);
          }
        });
        dom.remove(item, true);
        removeIfBlank(list);
        let caret = last2 || source[0] || container;
        while (last2 && caret.lastChild) {
          caret = caret.lastChild;
        }
        if (dom.isVoid(caret)) {
          range.create(caret.parentNode, dom.position(caret) + (last2 ? 1 : 0)).select();
        } else {
          range.create(caret, last2 ? dom.nodeLength(caret) : 0).select();
        }
      };
    }
  }
  function isBehind(node, rng) {
    return dom.position(node) >= rng.so && node.parentNode === rng.sc || !!(rng.sc.compareDocumentPosition(node) & Node.DOCUMENT_POSITION_FOLLOWING && !rng.sc.contains(node));
  }
  class Typing {
    constructor(context) {
      this.bullet = new Bullet();
      this.options = context.options;
    }
    /**
     * insert tab
     *
     * @param {WrappedRange} rng
     * @param {Number} tabsize
     */
    insertTab(rng, tabsize) {
      const tab = dom.createText(new Array(tabsize + 1).join(dom.NBSP_CHAR));
      rng = rng.deleteContents();
      rng.insertNode(tab, true);
      rng = range.create(tab, tabsize);
      rng.select();
    }
    /**
     * insert paragraph
     *
     * @param {jQuery} $editable
     * @param {WrappedRange} rng Can be used in unit tests to "mock" the range
     *
     * blockquoteBreakingLevel
     *   0 - No break, the new paragraph remains inside the quote
     *   1 - Break the first blockquote in the ancestors list
     *   2 - Break all blockquotes, so that the new paragraph is not quoted (this is the default)
     */
    insertParagraph(editable2, rng) {
      rng = rng || range.create(editable2);
      rng = rng.deleteContents();
      rng = rng.wrapBodyInlineWithPara();
      const paraOrCell = dom.ancestor(rng.sc, (node) => dom.isPara(node) || dom.isCell(node));
      const splitRoot = dom.isPara(paraOrCell) ? paraOrCell : null;
      let nextPara;
      if (splitRoot) {
        const left = this.bullet.leaveItem(splitRoot);
        if (left) {
          nextPara = left;
        } else {
          const last2 = splitRoot.lastChild;
          if (dom.isBR(last2) && last2.previousSibling && last2.previousSibling.contains(rng.sc) && !dom.isEmpty(splitRoot) && dom.isRightEdgePointOf(rng.getStartPoint(), last2.previousSibling)) {
            dom.remove(last2);
          }
          let blockquote = null;
          if (this.options.blockquoteBreakingLevel === 1) {
            blockquote = dom.ancestor(splitRoot, dom.isBlockquote);
          } else if (this.options.blockquoteBreakingLevel === 2) {
            blockquote = dom.lastAncestor(splitRoot, dom.isBlockquote);
          }
          if (blockquote) {
            nextPara = $__default.default(dom.emptyPara)[0];
            if (dom.isRightEdgePoint(rng.getStartPoint()) && dom.isBR(rng.sc.nextSibling)) {
              $__default.default(rng.sc.nextSibling).remove();
            }
            const { parentNode: parent, nextSibling: next2 } = blockquote;
            const split = dom.splitTree(blockquote, rng.getStartPoint(), { isDiscardEmptySplits: true });
            if (split) {
              split.parentNode.insertBefore(nextPara, split);
            } else {
              parent.insertBefore(nextPara, next2);
            }
          } else {
            const sublist = dom.isLi(splitRoot) && lists.from(splitRoot.childNodes).find((node) => dom.isList(node) && isBehind(node, rng));
            const tail2 = sublist ? dom.listNext(sublist) : [];
            tail2.forEach((node) => splitRoot.removeChild(node));
            nextPara = dom.splitTree(splitRoot, rng.getStartPoint());
            dom.appendChildNodes(nextPara, tail2);
            let emptyAnchors = dom.listDescendant(splitRoot, dom.isEmptyAnchor);
            emptyAnchors = emptyAnchors.concat(dom.listDescendant(nextPara, dom.isEmptyAnchor));
            $__default.default.each(emptyAnchors, (idx, anchor) => {
              dom.remove(anchor);
            });
            if ((dom.isHeading(nextPara) || dom.isPre(nextPara) || dom.isCustomStyleTag(nextPara)) && dom.isEmpty(nextPara)) {
              nextPara = dom.replace(nextPara, "p");
            }
          }
        }
      } else {
        const next2 = rng.sc.childNodes[rng.so];
        nextPara = $__default.default(dom.emptyPara)[0];
        if (next2) {
          rng.sc.insertBefore(nextPara, next2);
        } else {
          rng.sc.appendChild(nextPara);
        }
      }
      range.create(nextPara, 0).normalize().select().scrollIntoView(editable2);
    }
  }
  const CONTENT = "img,hr,table,iframe,video,audio,embed,object,canvas,svg,math,input,button,select,textarea,progress,meter";
  function createGrid(table) {
    const rows = Array.from(table.rows);
    const grid = rows.map(() => []);
    rows.forEach((row, rowIndex) => Array.from(row.cells).forEach((cell) => {
      var _a;
      let colIndex = 0;
      while (grid[rowIndex][colIndex]) {
        colIndex++;
      }
      const rowEnd = rowIndex + (cell.rowSpan || Infinity);
      for (let r = rowIndex; r < rowEnd && ((_a = rows[r]) == null ? void 0 : _a.parentNode) === row.parentNode; r++) {
        for (let c = colIndex; c < colIndex + cell.colSpan; c++) {
          grid[r][c] = grid[r][c] || {
            baseCell: cell,
            isRowSpan: cell.rowSpan !== 1,
            isColSpan: cell.colSpan > 1,
            isFirstRow: r === rowIndex,
            isFirstCol: c === colIndex
          };
        }
      }
    }));
    return grid;
  }
  function getArea(grid, cells) {
    const wanted = new Set(cells);
    const area = { top: Infinity, left: Infinity, bottom: -1, right: -1 };
    grid.forEach((row, r) => row.forEach(({ baseCell }, c) => {
      if (wanted.has(baseCell)) {
        area.top = Math.min(area.top, r);
        area.left = Math.min(area.left, c);
        area.bottom = r;
        area.right = Math.max(area.right, c);
      }
    }));
    return area;
  }
  function listCells$1(grid, area) {
    const positions = grid.slice(area.top, area.bottom + 1).flatMap((row) => row.slice(area.left, area.right + 1));
    return Array.from(new Set(positions.filter(Boolean).map(({ baseCell }) => baseCell)));
  }
  function removeHollowTracks(table, area) {
    const grid = createGrid(table);
    const rows = Array.from(table.rows);
    const shrink = (positions, name) => {
      new Set(positions.filter(Boolean).map(({ baseCell }) => baseCell)).forEach((cell) => {
        if (cell[name]) {
          setSpan(cell, name, cell[name] - 1);
        }
      });
    };
    for (let r = area.top; r <= area.bottom; r++) {
      if (!rows[r].cells.length) {
        shrink(grid[r], "rowSpan");
        rows[r].remove();
      }
    }
    if (Array.from(table.children).some((child) => /^COL/.test(child.nodeName))) {
      return;
    }
    for (let c = area.left; c <= area.right; c++) {
      const column = grid.map((row) => row[c]);
      if (!column.some((position2) => position2 == null ? void 0 : position2.isFirstCol)) {
        shrink(column, "colSpan");
      }
    }
  }
  function wrapInlines(cell) {
    let para = null;
    lists.from(cell.childNodes).forEach((node) => {
      if (!dom.isInline(node) || dom.listDescendant(node, dom.isBlock).length) {
        para = null;
      } else if (para) {
        para.appendChild(node);
      } else if (dom.isElement(node) || dom.isText(node) && node.data.trim()) {
        para = dom.wrap(node, "p");
      }
    });
    Array.from(cell.children).filter((child) => dom.isPara(child) && !child.attributes.length && dom.isEmpty(child)).forEach((child) => child.remove());
  }
  function setSpan(cell, name, count) {
    if (count > 1) {
      cell.setAttribute(name, String(count));
    } else {
      cell.removeAttribute(name);
    }
  }
  function createLike(name, base, except) {
    const node = document.createElement(name);
    Array.from(base.attributes).filter((attr) => attr.name !== "id" && attr.name !== except).forEach((attr) => node.setAttributeNode(attr.cloneNode()));
    return node;
  }
  function createCell(base, except) {
    const cell = createLike("td", base, except);
    cell.innerHTML = dom.blank;
    return cell;
  }
  const TableResultAction = function(startPoint, where, action, domTable, isBefore) {
    const _startPoint = { "colPos": 0, "rowPos": 0 };
    const _virtualTable = createGrid(domTable);
    const _actionCellList = [];
    function getDeleteResultActionToCell(cell) {
      switch (where) {
        case TableResultAction.where.Column:
          if (cell.isColSpan) {
            return TableResultAction.resultAction.SubtractSpanCount;
          }
          break;
        case TableResultAction.where.Row:
          if (cell.isFirstRow && cell.isRowSpan) {
            return TableResultAction.resultAction.AddCell;
          } else if (cell.isRowSpan) {
            return TableResultAction.resultAction.SubtractSpanCount;
          }
          break;
      }
      return TableResultAction.resultAction.RemoveCell;
    }
    function getAddResultActionToCell(cell) {
      switch (where) {
        case TableResultAction.where.Column:
          if (cell.isColSpan && !(isBefore && cell.isFirstCol)) {
            return TableResultAction.resultAction.SumSpanCount;
          }
          break;
        case TableResultAction.where.Row:
          if (cell.isRowSpan && !(isBefore && cell.isFirstRow)) {
            return TableResultAction.resultAction.SumSpanCount;
          }
          break;
      }
      return TableResultAction.resultAction.AddCell;
    }
    function findNextRowCell(cell) {
      var _a;
      const colIndex = _virtualTable[_startPoint.rowPos].findIndex((position2) => (position2 == null ? void 0 : position2.baseCell) === cell);
      const nextRow = _virtualTable[_startPoint.rowPos + 1] || [];
      return (_a = nextRow.find((position2, index) => (position2 == null ? void 0 : position2.isFirstRow) && index > colIndex)) == null ? void 0 : _a.baseCell;
    }
    function getBaseRowIndex() {
      var _a, _b;
      let rowIndex = _startPoint.rowPos;
      if (action === TableResultAction.requestAction.Add && !isBefore) {
        while (((_b = (_a = _virtualTable[rowIndex + 1]) == null ? void 0 : _a[_startPoint.colPos]) == null ? void 0 : _b.baseCell) === startPoint) {
          rowIndex++;
        }
      }
      return rowIndex;
    }
    this.getBaseRow = () => domTable.rows[getBaseRowIndex()];
    this.getActionList = function() {
      const isRow = where === TableResultAction.where.Row;
      const cells = isRow ? _virtualTable[getBaseRowIndex()] : _virtualTable.map((row) => row[_startPoint.colPos]);
      cells.forEach((cell) => {
        if (!cell || !(isRow ? cell.isFirstCol : cell.isFirstRow)) {
          return;
        }
        const resultAction = action === TableResultAction.requestAction.Add ? getAddResultActionToCell(cell) : getDeleteResultActionToCell(cell);
        _actionCellList.push({
          baseCell: cell.baseCell,
          action: resultAction,
          nextRowCell: isRow && action === TableResultAction.requestAction.Delete ? findNextRowCell(cell.baseCell) : void 0
        });
      });
      return _actionCellList;
    };
    if (startPoint) {
      const { top, left } = getArea(_virtualTable, [startPoint]);
      _startPoint.rowPos = top;
      _startPoint.colPos = left;
    }
  };
  TableResultAction.where = { "Row": 0, "Column": 1 };
  TableResultAction.requestAction = { "Add": 0, "Delete": 1 };
  TableResultAction.resultAction = { "Ignore": 0, "SubtractSpanCount": 1, "RemoveCell": 2, "AddCell": 3, "SumSpanCount": 4 };
  class Table {
    /**
     * handle tab key
     *
     * @param {WrappedRange} rng
     * @param {Boolean} isShift
     */
    tab(rng, isShift) {
      const cell = dom.ancestor(rng.commonAncestor(), dom.isCell);
      const table = dom.ancestor(cell, dom.isTable);
      const cells = dom.listDescendant(table, dom.isCell);
      const nextCell = lists[isShift ? "prev" : "next"](cells, cell);
      if (nextCell) {
        range.create(nextCell, 0).select();
      }
    }
    /**
     * Add a new row
     *
     * @param {WrappedRange} rng
     * @param {String} position (top/bottom)
     * @return {Node}
     */
    addRow(rng, position2) {
      const cell = dom.ancestor(rng.commonAncestor(), dom.isCell);
      const currentTr = $__default.default(cell).closest("tr");
      const vTable = new TableResultAction(
        cell,
        TableResultAction.where.Row,
        TableResultAction.requestAction.Add,
        $__default.default(currentTr).closest("table")[0],
        position2 === "top"
      );
      const actions = vTable.getActionList();
      const baseRow = vTable.getBaseRow();
      const newRow = createLike("tr", baseRow);
      for (let idCell = 0; idCell < actions.length; idCell++) {
        const currentCell = actions[idCell];
        switch (currentCell.action) {
          case TableResultAction.resultAction.AddCell:
            newRow.append(createCell(currentCell.baseCell, "rowspan"));
            break;
          case TableResultAction.resultAction.SumSpanCount:
            if (currentCell.baseCell.rowSpan) {
              setSpan(currentCell.baseCell, "rowSpan", currentCell.baseCell.rowSpan + 1);
            }
            break;
        }
      }
      if (position2 === "top") {
        $__default.default(baseRow).before(newRow);
      } else {
        $__default.default(baseRow).after(newRow);
      }
    }
    /**
     * Add a new col
     *
     * @param {WrappedRange} rng
     * @param {String} position (left/right)
     * @return {Node}
     */
    addCol(rng, position2) {
      const cell = dom.ancestor(rng.commonAncestor(), dom.isCell);
      const row = $__default.default(cell).closest("tr");
      const vTable = new TableResultAction(
        cell,
        TableResultAction.where.Column,
        TableResultAction.requestAction.Add,
        $__default.default(row).closest("table")[0],
        position2 !== "right"
      );
      const actions = vTable.getActionList();
      for (let actionIndex = 0; actionIndex < actions.length; actionIndex++) {
        const currentCell = actions[actionIndex];
        switch (currentCell.action) {
          case TableResultAction.resultAction.AddCell:
            {
              const newTd = createCell(currentCell.baseCell, "colspan");
              if (position2 === "right") {
                $__default.default(currentCell.baseCell).after(newTd);
              } else {
                $__default.default(currentCell.baseCell).before(newTd);
              }
            }
            break;
          case TableResultAction.resultAction.SumSpanCount:
            setSpan(currentCell.baseCell, "colSpan", currentCell.baseCell.colSpan + 1);
            break;
        }
      }
    }
    /**
     * Delete current row
     *
     * @param {WrappedRange} rng
     * @return {Node}
     */
    deleteRow(rng) {
      const cell = dom.ancestor(rng.commonAncestor(), dom.isCell);
      const row = $__default.default(cell).closest("tr");
      const vTable = new TableResultAction(
        cell,
        TableResultAction.where.Row,
        TableResultAction.requestAction.Delete,
        $__default.default(row).closest("table")[0]
      );
      const actions = vTable.getActionList();
      for (let actionIndex = 0; actionIndex < actions.length; actionIndex++) {
        if (!actions[actionIndex]) {
          continue;
        }
        const { baseCell, nextRowCell } = actions[actionIndex];
        switch (actions[actionIndex].action) {
          case TableResultAction.resultAction.Ignore:
            continue;
          case TableResultAction.resultAction.AddCell:
            {
              const nextRow = row.next("tr")[0];
              if (!nextRow) {
                continue;
              }
              nextRow.insertBefore(baseCell, nextRowCell || null);
              if (baseCell.rowSpan) {
                setSpan(baseCell, "rowSpan", baseCell.rowSpan - 1);
              }
              if (baseCell === cell) {
                baseCell.innerHTML = "";
              }
            }
            continue;
          case TableResultAction.resultAction.SubtractSpanCount:
            if (baseCell.rowSpan) {
              setSpan(baseCell, "rowSpan", baseCell.rowSpan - 1);
            }
            continue;
          case TableResultAction.resultAction.RemoveCell:
            continue;
        }
      }
      row.remove();
    }
    /**
     * Delete current col
     *
     * @param {WrappedRange} rng
     * @return {Node}
     */
    deleteCol(rng) {
      const cell = dom.ancestor(rng.commonAncestor(), dom.isCell);
      const row = $__default.default(cell).closest("tr");
      const vTable = new TableResultAction(
        cell,
        TableResultAction.where.Column,
        TableResultAction.requestAction.Delete,
        $__default.default(row).closest("table")[0]
      );
      const actions = vTable.getActionList();
      for (let actionIndex = 0; actionIndex < actions.length; actionIndex++) {
        if (!actions[actionIndex]) {
          continue;
        }
        switch (actions[actionIndex].action) {
          case TableResultAction.resultAction.Ignore:
            continue;
          case TableResultAction.resultAction.SubtractSpanCount:
            {
              const baseCell = actions[actionIndex].baseCell;
              setSpan(baseCell, "colSpan", baseCell.colSpan - 1);
              if (baseCell === cell) {
                baseCell.innerHTML = "";
              }
            }
            continue;
          case TableResultAction.resultAction.RemoveCell:
            dom.remove(actions[actionIndex].baseCell, true);
            continue;
        }
      }
    }
    /**
     * create empty table element
     *
     * @param {Number} rowCount
     * @param {Number} colCount
     * @return {Node}
     */
    createTable(colCount, rowCount, options) {
      const tds = [];
      let tdHTML;
      for (let idxCol = 0; idxCol < colCount; idxCol++) {
        tds.push("<td>" + dom.blank + "</td>");
      }
      tdHTML = tds.join("");
      const trs = [];
      let trHTML;
      for (let idxRow = 0; idxRow < rowCount; idxRow++) {
        trs.push("<tr>" + tdHTML + "</tr>");
      }
      trHTML = trs.join("");
      const $table = $__default.default("<table>" + trHTML + "</table>");
      if (options && options.tableClassName) {
        $table.addClass(options.tableClassName);
      }
      return $table[0];
    }
    /**
     * Delete current table
     *
     * @param {WrappedRange} rng
     * @return {Node}
     */
    deleteTable(rng) {
      const cell = dom.ancestor(rng.commonAncestor(), dom.isCell);
      $__default.default(cell).closest("table").remove();
    }
    /** Whether an element has no text and no other content. */
    isBlank(element) {
      return !element.textContent.trim() && !element.querySelector(CONTENT);
    }
    /** Create a range at the end of a cell, before a <br> that holds its last line open. */
    createRangeAtEnd(cell) {
      return range.create(cell, dom.nodeLength(cell) - (dom.isBR(cell.lastChild) ? 1 : 0)).normalize();
    }
    /**
     * List the cells of the rectangle from one node to another, extended to whole
     * merged cells. They belong to the innermost table that has a cell around
     * each of the two nodes.
     */
    findCells(from2, to) {
      for (let first = dom.ancestor(from2, dom.isCell); first; first = dom.ancestor(first.parentNode, dom.isCell)) {
        const table = first.closest("table");
        if (!table.contains(to)) {
          continue;
        }
        let last2 = dom.ancestor(to, dom.isCell);
        while (last2 && last2.closest("table") !== table) {
          last2 = dom.ancestor(last2.parentNode, dom.isCell);
        }
        if (!last2 || first === last2) {
          return last2 ? [first] : [];
        }
        const grid = createGrid(table);
        let cells = [first, last2];
        let count;
        do {
          count = cells.length;
          cells = listCells$1(grid, getArea(grid, cells));
        } while (cells.length !== count);
        return cells;
      }
      return [];
    }
    /** Whether the given cells are all of those in the rectangle around them. */
    isRectangle(cells) {
      const grid = createGrid(cells[0].closest("table"));
      return listCells$1(grid, getArea(grid, cells)).length === cells.length;
    }
    /**
     * Whether a cell touches an outer edge of its table.
     *
     * @param isEnd - the last row, else the first one
     */
    isInEdgeRow(cell, isEnd) {
      const grid = createGrid(cell.closest("table"));
      const area = getArea(grid, [cell]);
      return isEnd ? area.bottom === grid.length - 1 : area.top === 0;
    }
    /** Create a table of the given cells, which form a rectangle. */
    copyCells(cells) {
      const table = cells[0].closest("table");
      const copy2 = table.cloneNode();
      copy2.removeAttribute("id");
      const area = getArea(createGrid(table), cells);
      let section;
      let sectionCopy = copy2;
      Array.from(table.rows).slice(area.top, area.bottom + 1).forEach((row) => {
        if (row.parentNode !== section) {
          section = row.parentNode;
          sectionCopy = section === table ? copy2 : copy2.appendChild(section.cloneNode());
        }
        const rowCopy = sectionCopy.appendChild(row.cloneNode());
        cells.filter((cell) => cell.parentNode === row).forEach((cell) => rowCopy.appendChild(cell.cloneNode(true)));
      });
      removeHollowTracks(copy2, { top: 0, left: 0, bottom: copy2.rows.length - 1, right: area.right - area.left });
      return copy2;
    }
    /** Whether the given cells can become one: no cell goes from a thead to a tbody. */
    canMerge(cells) {
      return cells.length > 1 && cells.every((cell) => cell.parentNode.parentNode === cells[0].parentNode.parentNode);
    }
    /**
     * Merge cells that form a rectangle.
     *
     * @return the merged cell
     */
    mergeCells(cells) {
      const [base] = cells;
      const table = base.closest("table");
      const area = getArea(createGrid(table), cells);
      const filled = cells.filter((cell) => !this.isBlank(cell));
      if (filled.length > 1) {
        filled.forEach(wrapInlines);
      }
      if (filled.length && filled[0] !== base) {
        base.innerHTML = "";
      }
      cells.filter((cell) => cell !== base).forEach((cell) => {
        if (filled.includes(cell)) {
          dom.appendChildNodes(base, lists.from(cell.childNodes));
        }
        cell.remove();
      });
      setSpan(base, "rowSpan", area.bottom - area.top + 1);
      setSpan(base, "colSpan", area.right - area.left + 1);
      removeHollowTracks(table, area);
      return base;
    }
    /** The positions that a cell can be split into. */
    getSplitArea(grid, cell) {
      const area = getArea(grid, [cell]);
      const width = grid.reduce((max, row) => row.reduce((end, { baseCell }, c) => baseCell === cell ? end : Math.max(end, c + 1), max), 0);
      if (width > area.left) {
        area.right = Math.min(area.right, width - 1);
      }
      return area;
    }
    /** Whether a cell covers several rows or columns. */
    canSplit(cell) {
      if (cell.rowSpan === 1 && cell.colSpan === 1) {
        return false;
      }
      const area = this.getSplitArea(createGrid(cell.closest("table")), cell);
      return area.bottom > area.top || area.right > area.left;
    }
    /** Split a merged cell. Its content stays in the first one of the new cells. */
    splitCell(cell) {
      const table = cell.closest("table");
      const grid = createGrid(table);
      const area = this.getSplitArea(grid, cell);
      for (let r = area.top; r <= area.bottom; r++) {
        const next2 = grid[r].find((position2, c) => c > area.right && (position2 == null ? void 0 : position2.isFirstRow) && position2.isFirstCol && position2.baseCell !== cell);
        for (let c = area.left; c <= area.right; c++) {
          if (r > area.top || c > area.left) {
            const added = createLike(cell.nodeName.toLowerCase(), cell, "rowspan");
            added.removeAttribute("colspan");
            added.innerHTML = dom.blank;
            table.rows[r].insertBefore(added, next2 ? next2.baseCell : null);
          }
        }
      }
      setSpan(cell, "rowSpan", 1);
      setSpan(cell, "colSpan", 1);
    }
  }
  const INPUT_TYPES = {
    bold: "formatBold",
    italic: "formatItalic",
    underline: "formatUnderline",
    strikethrough: "formatStrikeThrough",
    superscript: "formatSuperscript",
    subscript: "formatSubscript",
    justifyLeft: "formatJustifyLeft",
    justifyCenter: "formatJustifyCenter",
    justifyRight: "formatJustifyRight",
    justifyFull: "formatJustifyFull",
    removeFormat: "formatRemove",
    foreColor: "formatFontColor",
    backColor: "formatBackColor",
    formatBlock: "",
    unlink: ""
  };
  const KEY_BOGUS = "bogus";
  const MAILTO_PATTERN$1 = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
  const TEL_PATTERN$1 = /^(\+?\d{1,3}[\s-]?)?(\d{1,4})[\s-]?(\d{1,4})[\s-]?(\d{1,4})$/;
  const URL_SCHEME_PATTERN$1 = /^([A-Za-z][A-Za-z0-9+-.]*\:|#|\/)/;
  class Editor {
    constructor(context) {
      this.context = context;
      this.$note = context.layoutInfo.note;
      this.$editor = context.layoutInfo.editor;
      this.$editable = context.layoutInfo.editable;
      this.options = context.options;
      this.lang = this.options.langInfo;
      this.editable = this.$editable[0];
      this.lastRange = null;
      this.snapshot = null;
      this.style = new Style();
      this.table = new Table();
      this.typing = new Typing(context);
      this.bullet = new Bullet();
      this.history = new History(context);
      this.context.memo("help.escape", this.lang.help.escape);
      this.context.memo("help.undo", this.lang.help.undo);
      this.context.memo("help.redo", this.lang.help.redo);
      this.context.memo("help.tab", this.lang.help.tab);
      this.context.memo("help.untab", this.lang.help.untab);
      this.context.memo("help.insertParagraph", this.lang.help.insertParagraph);
      this.context.memo("help.insertOrderedList", this.lang.help.insertOrderedList);
      this.context.memo("help.insertUnorderedList", this.lang.help.insertUnorderedList);
      this.context.memo("help.indent", this.lang.help.indent);
      this.context.memo("help.outdent", this.lang.help.outdent);
      this.context.memo("help.formatPara", this.lang.help.formatPara);
      this.context.memo("help.insertHorizontalRule", this.lang.help.insertHorizontalRule);
      this.context.memo("help.fontName", this.lang.help.fontName);
      const commands = [
        "bold",
        "italic",
        "underline",
        "strikethrough",
        "superscript",
        "subscript",
        "justifyLeft",
        "justifyCenter",
        "justifyRight",
        "justifyFull",
        "formatBlock",
        "removeFormat",
        "backColor"
      ];
      for (let idx = 0, len = commands.length; idx < len; idx++) {
        this[commands[idx]] = /* @__PURE__ */ ((sCmd) => {
          return (value2) => {
            this.beforeCommand();
            this.applyFormat(sCmd, value2, false);
            this.setLastRange();
            this.afterCommand(true);
          };
        })(commands[idx]);
        this.context.memo("help." + commands[idx], this.lang.help[commands[idx]]);
      }
      this.fontName = this.wrapCommand((value2) => {
        return this.fontStyling("font-family", env.validFontName(value2));
      });
      this.fontSize = this.wrapCommand((value2) => {
        const unit = this.currentStyle()["font-size-unit"] || "px";
        return this.fontStyling("font-size", value2 + unit);
      });
      this.fontSizeUnit = this.wrapCommand((value2) => {
        const size = this.currentStyle()["font-size"];
        return this.fontStyling("font-size", size + value2);
      });
      for (let idx = 1; idx <= 6; idx++) {
        this["formatH" + idx] = /* @__PURE__ */ ((idx2) => {
          return () => {
            this.formatBlock("H" + idx2);
          };
        })(idx);
        this.context.memo("help.formatH" + idx, this.lang.help["formatH" + idx]);
      }
      this.insertParagraph = this.wrapCommand(() => {
        this.typing.insertParagraph(this.editable);
      });
      this.insertOrderedList = this.wrapCommand(() => {
        this.bullet.insertOrderedList(this.editable);
      });
      this.insertUnorderedList = this.wrapCommand(() => {
        this.bullet.insertUnorderedList(this.editable);
      });
      this.indent = () => {
        this.beforeCommand();
        this.bullet.indent(this.editable);
        this.afterCommand(this.history.isRecorded());
      };
      this.outdent = this.wrapCommand(() => {
        this.bullet.outdent(this.editable);
      });
      this.insertNode = this.wrapCommand((node) => {
        if (this.isLimited($__default.default(node).text().length)) {
          return;
        }
        const rng = this.getLastRange();
        rng.insertNode(node);
        this.setLastRange(range.createFromNodeAfter(node).select());
      });
      this.insertText = this.wrapCommand((text) => {
        if (this.isLimited(text.length)) {
          return;
        }
        const rng = this.getLastRange();
        const textNode = rng.insertNode(dom.createText(text));
        this.setLastRange(range.create(textNode, dom.nodeLength(textNode)).select());
      });
      this.pasteText = (text) => {
        if (this.isLimited(text.length)) {
          return;
        }
        this.beforeCommand();
        this.getLastRange().select();
        const stop = (event) => event.stopImmediatePropagation();
        document.addEventListener("input", stop, true);
        document.execCommand("insertText", false, text);
        document.removeEventListener("input", stop, true);
        this.setLastRange();
        this.afterCommand();
      };
      this.pasteHTML = this.wrapCommand((markup) => {
        if (this.isLimited(markup.length)) {
          return;
        }
        markup = this.context.invoke("codeview.purify", markup);
        const contents2 = this.getLastRange().pasteHTML(markup);
        if (contents2.length) {
          this.setLastRange(range.createFromNodeAfter(lists.last(contents2)).select());
        }
      });
      this.insertContents = this.wrapCommand((container) => {
        if (!container.hasChildNodes() || this.isLimited(container.textContent.length)) {
          return;
        }
        const contents2 = this.getLastRange().insertContents(container);
        this.setLastRange(range.createFromNodeAfter(lists.last(contents2)).select());
      });
      this.pasteContents = this.wrapCommand((container) => {
        const added = container.textContent.length - (this.context.invoke("cellSelection.getTextLength") || 0);
        if (!container.hasChildNodes() || this.isLimited(added)) {
          return;
        }
        this.context.invoke("cellSelection.replace");
        const rng = this.getLastRange().deleteContents();
        const line = dom.ancestor(rng.sc, (node) => dom.isPara(node) || dom.isCell(node));
        const filler = line && dom.isEmpty(line) ? line.querySelector("br") : null;
        let last2 = lists.last(rng.insertContents(container));
        if (filler && (filler.previousSibling || filler.nextSibling)) {
          filler.remove();
        }
        let empty = line;
        while (empty && this.editable.contains(empty) && !dom.isEditable(empty) && !dom.isCell(empty) && dom.isEmpty(empty)) {
          const parent = empty.parentElement;
          empty.remove();
          empty = parent;
        }
        while (last2.lastChild && !dom.isBR(last2.lastChild)) {
          last2 = last2.lastChild;
        }
        let caret;
        if (dom.isText(last2)) {
          let offset = last2.length;
          for (let prev2 = last2.previousSibling; dom.isText(prev2); prev2 = prev2.previousSibling) {
            offset += prev2.length;
            last2 = prev2.length ? prev2 : last2;
          }
          this.normalizeContent();
          caret = range.create(last2, offset);
        } else if (last2.lastChild) {
          caret = range.create(last2, dom.position(last2.lastChild));
        } else {
          caret = range.createFromNodeAfter(last2);
        }
        this.setLastRange(caret.select().scrollIntoView(this.editable));
      });
      this.formatBlock = this.wrapCommand((tagName, $target) => {
        const onApplyCustomStyle = this.options.callbacks.onApplyCustomStyle;
        if (onApplyCustomStyle) {
          onApplyCustomStyle.call(this, $target, this.context, this.onFormatBlock.bind(this), tagName);
        } else {
          this.onFormatBlock(tagName, $target);
        }
      });
      this.insertHorizontalRule = this.wrapCommand(() => {
        const hrNode = this.getLastRange().insertNode(dom.create("HR"));
        if (hrNode.nextSibling) {
          this.setLastRange(range.create(hrNode.nextSibling, 0).normalize().select());
        }
      });
      this.lineHeight = this.wrapCommand((value2) => {
        this.style.stylePara(this.getLastRange(), {
          lineHeight: value2
        });
      });
      const insertLink = this.wrapCommand((linkInfo, linkUrl) => {
        const rel = [];
        const linkText = linkInfo.text;
        const isNewWindow = linkInfo.isNewWindow;
        if (this.options.linkAddNoReferrer) {
          rel.push("noreferrer");
        }
        if (this.options.linkAddNoOpener) {
          rel.push("noopener");
        }
        let rng = linkInfo.range || this.getLastRange();
        const additionalTextLength = linkText.length - rng.toString().length;
        if (additionalTextLength > 0 && this.isLimited(additionalTextLength)) {
          return;
        }
        const isTextChanged = rng.toString() !== linkText;
        let anchors = [];
        if (isTextChanged) {
          rng = rng.deleteContents();
          const anchor = rng.insertNode($__default.default("<A></A>").text(linkText)[0]);
          anchors.push(anchor);
        } else {
          anchors = wrapWithLink(rng);
        }
        $__default.default.each(anchors, (idx, anchor) => {
          $__default.default(anchor).attr("href", linkUrl);
          if (isNewWindow) {
            $__default.default(anchor).attr("target", "_blank");
            if (rel.length) {
              $__default.default(anchor).attr("rel", rel.join(" "));
            }
          } else {
            $__default.default(anchor).removeAttr("target");
          }
        });
        if (anchors.length) {
          this.setLastRange(
            this.createRangeFromList(anchors).select()
          );
        }
      });
      this.createLink = (linkInfo) => {
        let linkUrl = linkInfo.url;
        if (typeof linkUrl === "string") {
          linkUrl = linkUrl.trim();
        }
        if (this.options.onCreateLink) {
          linkUrl = this.options.onCreateLink(linkUrl);
        } else {
          linkUrl = this.checkLinkUrl(linkUrl);
        }
        if (!isForbiddenLink(linkUrl, this.options)) {
          insertLink.call(this, linkInfo, linkUrl);
        }
      };
      this.color = this.wrapCommand((colorInfo) => {
        const foreColor = colorInfo.foreColor;
        const backColor = colorInfo.backColor;
        if (foreColor) {
          this.applyFormat("foreColor", foreColor);
        }
        if (backColor) {
          this.applyFormat("backColor", backColor);
        }
      });
      this.foreColor = this.wrapCommand((colorInfo) => {
        this.applyFormat("foreColor", colorInfo);
      });
      this.insertTable = this.wrapCommand((dim) => {
        const dimension = dim.split("x");
        const rng = this.getLastRange().deleteContents();
        rng.insertNode(this.table.createTable(dimension[0], dimension[1], this.options));
      });
      this.removeMedia = this.wrapCommand(() => {
        let $target = $__default.default(this.restoreTarget()).parent();
        if ($target.closest("figure").length) {
          $target.closest("figure").remove();
        } else {
          $target = $__default.default(this.restoreTarget()).detach();
        }
        this.setLastRange();
        this.context.triggerEvent("media.delete", $target, this.$editable);
      });
      this.floatMe = this.wrapCommand((value2) => {
        const $target = $__default.default(this.restoreTarget());
        $target.toggleClass("note-float-left", value2 === "left");
        $target.toggleClass("note-float-right", value2 === "right");
        $target.css("float", value2 === "none" ? "" : value2);
      });
      this.resize = this.wrapCommand((value2) => {
        const $target = $__default.default(this.restoreTarget());
        value2 = parseFloat(value2);
        if (value2 === 0) {
          $target.css("width", "");
        } else {
          $target.css({
            width: value2 * 100 + "%",
            height: ""
          });
        }
      });
    }
    initialize() {
      const keepsFiller = ({ keyCode, key: name }) => key.isMove(keyCode) || key.isNavigation(keyCode) || /^(?:Shift|Control|Alt|AltGraph|Meta)$/.test(name);
      this.$editable.on("keydown", (event) => {
        if (event.keyCode === key.code.ENTER) {
          this.context.triggerEvent("enter", event);
        }
        this.context.triggerEvent("keydown", event);
        this.snapshot = this.options.maxTextLength > 0 ? this.history.makeSnapshot() : null;
        this.hasKeyShortCut = false;
        if (!event.isDefaultPrevented()) {
          if (this.options.shortcuts) {
            this.hasKeyShortCut = this.handleKeyMap(event);
          } else {
            this.preventDefaultEditableShortCuts(event);
          }
        }
        if (event.keyCode === key.code.BACKSPACE && !event.isDefaultPrevented() && this.joinItem(event)) {
          event.preventDefault();
          this.hasKeyShortCut = true;
        }
        const isShortCut = event.metaKey || event.ctrlKey && !event.altKey;
        if (!event.isDefaultPrevented() && !isShortCut && !keepsFiller(event)) {
          this.selectFiller();
        }
        if (this.isLimited(1, event)) {
          const lastRange = this.getLastRange();
          if (lastRange.eo - lastRange.so === 0) {
            return false;
          }
        }
        this.setLastRange();
        if (this.options.recordEveryKeystroke) {
          if (this.hasKeyShortCut === false) {
            this.history.recordCommand();
          }
        }
      }).on("keyup", (event) => {
        this.setLastRange();
        if (!keepsFiller(event)) {
          this.collapseFiller();
        }
        this.context.triggerEvent("keyup", event);
      }).on("focus", (event) => {
        this.setLastRange();
        this.context.triggerEvent("focus", event);
      }).on("blur", (event) => {
        this.context.triggerEvent("blur", event);
      }).on("mousedown", (event) => {
        this.context.triggerEvent("mousedown", event);
      }).on("mouseup", (event) => {
        this.setLastRange();
        this.history.recordCommand();
        this.context.triggerEvent("mouseup", event);
      }).on("scroll", (event) => {
        this.context.triggerEvent("scroll", event);
      }).on("paste", (event) => {
        this.selectFiller();
        this.setLastRange();
        this.history.recordChanges();
        this.context.triggerEvent("paste", event);
      }).on("copy", (event) => {
        this.context.triggerEvent("copy", event);
      }).on("beforeinput", (event) => {
        var _a, _b, _c;
        this.history.openStep();
        this.filler = (_b = (_a = this.getFillerRange()) == null ? void 0 : _a.sc) != null ? _b : null;
        const input = event.originalEvent;
        const isJoin = !!input && !input.isComposing && !/^insertFrom/.test(input.inputType);
        const target = isJoin && ((_c = input.getTargetRanges) == null ? void 0 : _c.call(input)[0]);
        this.cleanJoin = target ? watchJoin(target) : null;
      }).on("input", (event) => {
        var _a, _b;
        (_a = this.cleanJoin) == null ? void 0 : _a.call(this);
        this.cleanJoin = null;
        if (!((_b = event.originalEvent) == null ? void 0 : _b.isComposing)) {
          this.removeFiller();
        }
        if (this.isLimited(0) && this.snapshot) {
          this.history.applySnapshot(this.snapshot);
        }
      });
      this.$editable.attr("spellcheck", String(this.options.spellCheck));
      this.$editable.attr("autocorrect", String(this.options.spellCheck));
      if (this.options.disableGrammar) {
        this.$editable.attr("data-gramm", "false");
      }
      if (!this.$editable.html()) {
        this.$editable.html(dom.html(this.$note) || dom.emptyPara);
      }
      const triggerChange = func.debounce(() => {
        this.context.triggerEvent("change", this.history.html(), this.$editable);
      }, 10);
      this.$editable.on(env.inputEventName, () => {
        if (!this.isChangeTriggered) {
          triggerChange();
        }
      });
      this.$editable.on("focusin", (event) => {
        this.context.triggerEvent("focusin", event);
      }).on("focusout", (event) => {
        this.context.triggerEvent("focusout", event);
      });
      if (this.options.airMode) {
        if (this.options.overrideContextMenu) {
          this.$editor.on("contextmenu", (event) => {
            this.context.triggerEvent("contextmenu", event);
            return false;
          });
        }
      } else {
        if (this.options.width) {
          this.$editor.outerWidth(this.options.width);
        }
        if (this.options.height) {
          this.$editable.outerHeight(this.options.height);
        }
        if (this.options.maxHeight) {
          this.$editable.css("max-height", this.options.maxHeight);
        }
        if (this.options.minHeight) {
          this.$editable.css("min-height", this.options.minHeight);
        }
      }
      this.history.recordUndo();
      this.setLastRange();
    }
    destroy() {
      this.$editable.off();
      this.history.destroy();
    }
    handleKeyMap(event) {
      const keyMap = this.options.keyMap[env.isMac ? "mac" : "pc"];
      const keys = [];
      if (event.metaKey) {
        keys.push("CMD");
      }
      if (event.ctrlKey && !event.altKey) {
        keys.push("CTRL");
      }
      if (event.shiftKey) {
        keys.push("SHIFT");
      }
      const keyName = key.nameFromCode[event.keyCode];
      if (keyName) {
        keys.push(keyName);
      }
      const eventName = keyMap[keys.join("+")];
      if (keyName === "TAB" && this.options.tabDisable) {
        this.afterCommand();
      } else if (eventName) {
        if (this.context.invoke(eventName) !== false) {
          event.preventDefault();
          return true;
        }
      } else if (key.isEdit(event.keyCode)) {
        if (key.isRemove(event.keyCode)) {
          this.context.invoke("removed");
        }
        this.afterCommand();
      }
      return false;
    }
    preventDefaultEditableShortCuts(event) {
      if ((event.ctrlKey || event.metaKey) && lists.contains([66, 73, 85], event.keyCode)) {
        event.preventDefault();
      }
    }
    isLimited(pad, event) {
      pad = pad || 0;
      if (typeof event !== "undefined") {
        if (key.isMove(event.keyCode) || key.isNavigation(event.keyCode) || (event.ctrlKey || event.metaKey) || lists.contains([key.code.BACKSPACE, key.code.DELETE, key.code.TAB], event.keyCode)) {
          return false;
        }
      }
      if (this.options.maxTextLength > 0) {
        if (this.$editable.text().length + pad > this.options.maxTextLength) {
          return true;
        }
      }
      return false;
    }
    checkLinkUrl(linkUrl) {
      if (MAILTO_PATTERN$1.test(linkUrl)) {
        return "mailto:" + linkUrl;
      } else if (TEL_PATTERN$1.test(linkUrl)) {
        return "tel:" + linkUrl;
      } else if (!URL_SCHEME_PATTERN$1.test(linkUrl)) {
        return "http://" + linkUrl;
      }
      return linkUrl;
    }
    /**
     * create range
     * @return {WrappedRange}
     */
    createRange() {
      this.focus();
      this.setLastRange();
      return this.getLastRange();
    }
    /**
     * create a new range from the list of elements
     *
     * @param {list} dom element list
     * @return {WrappedRange}
     */
    createRangeFromList(lst) {
      const startRange = range.createFromNodeBefore(lists.head(lst));
      const startPoint = startRange.getStartPoint();
      const endRange = range.createFromNodeAfter(lists.last(lst));
      const endPoint = endRange.getEndPoint();
      return range.create(
        startPoint.node,
        startPoint.offset,
        endPoint.node,
        endPoint.offset
      );
    }
    /**
     * set the last range
     *
     * if given rng is exist, set rng as the last range
     * or create a new range at the end of the document
     *
     * @param {WrappedRange} rng
     */
    setLastRange(rng) {
      if (rng) {
        this.lastRange = rng;
      } else {
        this.lastRange = range.create(this.editable);
        if (!this.editable.contains(this.lastRange.sc)) {
          this.lastRange = range.createFromBodyElement(this.editable);
        }
      }
    }
    /**
     * get the last range
     *
     * if there is a saved last range, return it
     * or create a new range and return it
     *
     * @return {WrappedRange}
     */
    getLastRange() {
      if (!this.lastRange || !this.editable.contains(this.lastRange.sc) || !this.editable.contains(this.lastRange.ec)) {
        this.setLastRange();
      }
      return this.lastRange;
    }
    /**
     * saveRange
     *
     * save current range
     *
     * @param {Boolean} [thenCollapse=false]
     */
    saveRange(thenCollapse) {
      if (thenCollapse) {
        this.getLastRange().collapse().select();
      }
    }
    /**
     * restoreRange
     *
     * restore lately range
     */
    restoreRange() {
      if (this.lastRange) {
        this.lastRange.select();
        this.focus();
      }
    }
    saveTarget(node) {
      this.$editable.data("target", node);
    }
    clearTarget() {
      this.$editable.removeData("target");
    }
    restoreTarget() {
      return this.$editable.data("target");
    }
    /**
     * currentStyle
     *
     * current style
     * @return {Object|Boolean} unfocus
     */
    currentStyle() {
      let rng = range.create();
      if (rng) {
        rng = rng.normalize();
      }
      return rng ? this.style.current(rng) : this.style.fromNode(this.$editable);
    }
    /**
     * style from node
     *
     * @param {jQuery} $node
     * @return {Object}
     */
    styleFromNode($node) {
      return this.style.fromNode($node);
    }
    /**
     * undo
     */
    undo() {
      this.context.triggerEvent("before.command", this.history.html());
      this.history.undo();
      this.setLastRange();
      this.context.triggerEvent("change", this.history.html(), this.$editable);
    }
    /*
    * commit
    */
    commit() {
      this.context.triggerEvent("before.command", this.history.html());
      this.history.commit();
      this.context.triggerEvent("change", this.history.html(), this.$editable);
    }
    /**
     * redo
     */
    redo() {
      this.context.triggerEvent("before.command", this.history.html());
      this.history.redo();
      this.setLastRange();
      this.context.triggerEvent("change", this.history.html(), this.$editable);
    }
    /**
     * Give what changed since the last record an undo step of its own, before and
     * after the contents are set without a command.
     */
    recordChanges() {
      this.history.recordChanges();
    }
    /**
     * before command
     */
    beforeCommand() {
      this.context.triggerEvent("before.command", this.history.html());
      document.execCommand("styleWithCSS", false, this.options.styleWithCSS);
      this.focus();
      this.history.recordChanges();
      this.history.openStep();
      this.selectFiller();
    }
    /**
     * after command
     * @param {Boolean} isPreventTrigger
     */
    afterCommand(isPreventTrigger) {
      this.normalizeContent();
      this.collapseFiller();
      this.history.recordCommand();
      if (!isPreventTrigger) {
        this.context.triggerEvent("change", this.history.html(), this.$editable);
      }
    }
    /**
     * The selected part of the filler that holds a new font until text is typed,
     * see fontStyling().
     */
    getFillerRange() {
      const rng = range.create();
      if (!rng || !this.editable.contains(rng.ec) || !dom.isText(rng.ec) || rng.ec.nodeValue !== dom.ZERO_WIDTH_NBSP_CHAR) {
        return null;
      }
      if (rng.sc !== rng.ec) {
        let next2 = rng.sc;
        while (next2 && !next2.nextSibling && !dom.isPara(next2)) {
          next2 = next2.parentNode;
        }
        next2 = next2 && !dom.isPara(next2) ? next2.nextSibling : null;
        while (next2 && next2.firstChild) {
          next2 = next2.firstChild;
        }
        if (next2 !== rng.ec || !dom.isText(rng.sc) || rng.so !== dom.nodeLength(rng.sc)) {
          return null;
        }
      }
      return range.createFromNode(rng.ec);
    }
    /**
     * Select the filler, so that what comes next replaces it.
     */
    selectFiller() {
      const rng = this.getFillerRange();
      if (rng) {
        this.setLastRange(rng.select());
      }
    }
    /**
     * Put the caret behind the filler, as browsers hide it while text is selected.
     */
    collapseFiller() {
      const rng = this.getFillerRange();
      if (rng) {
        this.setLastRange(rng.collapse().select());
      }
    }
    /**
     * Remove the filler from the text that was put behind it without a key event,
     * for example by an emoji picker. The browser moves the caret along.
     */
    removeFiller() {
      const rng = range.create();
      if (rng && rng.isCollapsed() && rng.sc === this.filler && rng.sc.nodeValue.length > 1 && rng.sc.nodeValue.charAt(0) === dom.ZERO_WIDTH_NBSP_CHAR) {
        rng.sc.deleteData(0, 1);
        this.setLastRange();
      }
    }
    /**
     * Handle Backspace at the start of a list item, unless the browser has to.
     */
    joinItem(event) {
      var _a;
      const isComposing = (_a = event.originalEvent) == null ? void 0 : _a.isComposing;
      const hasModifier = event.ctrlKey || event.metaKey || event.altKey;
      const join = !isComposing && !hasModifier && this.bullet.getJoin(range.create(this.editable));
      if (join) {
        this.wrapCommand(join).call(this);
      }
      return !!join;
    }
    /**
     * handle tab key
     */
    tab() {
      const rng = this.getLastRange();
      if (rng.isCollapsed() && rng.isOnCell()) {
        this.table.tab(rng);
      } else if (this.bullet.isAtItemStart(rng)) {
        this.indent();
      } else {
        if (this.options.tabSize === 0) {
          return false;
        }
        if (!this.isLimited(this.options.tabSize)) {
          this.beforeCommand();
          this.typing.insertTab(this.getLastRange(), this.options.tabSize);
          this.afterCommand();
        }
      }
    }
    /**
     * handle shift+tab key
     */
    untab() {
      const rng = this.getLastRange();
      if (rng.isCollapsed() && rng.isOnCell()) {
        this.table.tab(rng, true);
      } else if (this.bullet.isAtItemStart(rng)) {
        this.outdent();
      } else {
        if (this.options.tabSize === 0) {
          return false;
        }
      }
    }
    /**
     * run given function between beforeCommand and afterCommand
     */
    wrapCommand(fn) {
      return function() {
        this.beforeCommand();
        fn.apply(this, arguments);
        this.afterCommand();
      };
    }
    /**
     * removed (function added by 1der1)
    */
    removed(rng, node, tagName) {
      rng = range.create() || void 0;
      if (rng && rng.isCollapsed() && rng.isOnCell()) {
        node = rng.ec;
        if ((tagName = node.tagName) && node.childElementCount === 1 && node.childNodes[0].tagName === "BR") {
          if (tagName === "P") {
            node.remove();
          } else if (["TH", "TD"].indexOf(tagName) >= 0) {
            node.firstChild.remove();
          }
        }
      }
    }
    /**
     * insert image
     *
     * @param {String} src
     * @param {String|Function} param
     * @return {Promise}
     */
    insertImage(src, param) {
      return createImage(src).then(($image) => {
        this.beforeCommand();
        if (typeof param === "function") {
          param($image);
        } else {
          if (typeof param === "string") {
            $image.attr("data-filename", param);
          }
          $image.css("width", Math.min(this.$editable.width(), $image.width()));
        }
        $image.show();
        this.getLastRange().insertNode($image[0]);
        this.setLastRange(range.createFromNodeAfter($image[0]).select());
        this.afterCommand();
      }).fail((e) => {
        this.context.triggerEvent("image.upload.error", e);
      });
    }
    /**
     * insertImages
     * @param {File[]} files
     */
    insertImagesAsDataURL(files) {
      $__default.default.each(files, (idx, file) => {
        const filename = file.name;
        if (this.options.maximumImageFileSize && this.options.maximumImageFileSize < file.size) {
          this.context.triggerEvent("image.upload.error", this.lang.image.maximumFileSizeError);
        } else {
          readFileAsDataURL(file).then((dataURL) => {
            return this.insertImage(dataURL, filename);
          }, () => {
            this.context.triggerEvent("image.upload.error");
          });
        }
      });
    }
    /**
     * insertImagesOrCallback
     * @param {File[]} files
     */
    insertImagesOrCallback(files) {
      const callbacks = this.options.callbacks;
      if (callbacks.onImageUpload) {
        this.context.triggerEvent("image.upload", files);
      } else {
        this.insertImagesAsDataURL(files);
      }
    }
    /**
     * return selected plain text
     * @return {String} text
     */
    getSelectedText() {
      let rng = this.getLastRange();
      if (rng.isOnAnchor()) {
        rng = range.createFromNode(dom.ancestor(rng.sc, dom.isAnchor));
      }
      return rng.toString();
    }
    onFormatBlock(tagName, $target) {
      this.applyFormat("formatBlock", tagName);
      if ($target && $target.length) {
        if ($target[0].tagName.toUpperCase() !== tagName.toUpperCase()) {
          $target = $target.find(tagName);
        }
        if ($target && $target.length) {
          const currentRange = this.createRange();
          const $parent = $__default.default([currentRange.sc, currentRange.ec]).closest(tagName);
          $parent.removeClass();
          const className = $target[0].className || "";
          if (className) {
            $parent.addClass(className);
          }
        }
      }
    }
    formatPara() {
      this.formatBlock("P");
    }
    /**
     * Run a command on the selection, like document.execCommand
     *
     * @param isChangeTriggered - whether the caller triggers change
     */
    applyFormat(command, value2, isChangeTriggered = true) {
      const rng = range.create();
      if (!rng || !this.editable.contains(rng.sc) || !this.editable.contains(rng.ec)) {
        return;
      }
      const isWithCSS = this.options.styleWithCSS;
      let result;
      switch (command) {
        case "formatBlock":
          result = formatBlock(rng, value2);
          break;
        case "justifyLeft":
        case "justifyCenter":
        case "justifyRight":
        case "justifyFull":
          result = justify(rng, command.slice(7).toLowerCase().replace("full", "justify"));
          break;
        default:
          if (rng.isCollapsed()) {
            this.isChangeTriggered = isChangeTriggered;
            document.execCommand(command, false, value2);
            this.isChangeTriggered = false;
            return;
          }
          if (command === "removeFormat") {
            result = removeFormat(rng);
          } else if (command === "foreColor" || command === "backColor") {
            result = setColor(rng, command, value2, isWithCSS);
          } else {
            result = toggle(rng, command, isWithCSS);
          }
      }
      if (result) {
        mergeTexts(result, this.editable).select();
        this.triggerInput(command, isChangeTriggered);
      }
    }
    /**
     * Tell the page about a command, as a browser does
     */
    triggerInput(command, isChangeTriggered) {
      this.isChangeTriggered = isChangeTriggered;
      this.editable.dispatchEvent(new InputEvent("input", { bubbles: true, inputType: INPUT_TYPES[command] }));
      this.isChangeTriggered = false;
    }
    /**
     * Insert the filler at the caret, in the format of the text to come
     */
    insertFiller(rng) {
      const pending = getPending(rng);
      const filler = dom.createText(dom.ZERO_WIDTH_NBSP_CHAR);
      rng = rng.wrapBodyInlineWithPara();
      const anchor = dom.ancestor(rng.sc, dom.isAnchor);
      if (anchor && dom.isRightEdgePointOf(rng.getStartPoint(), anchor)) {
        dom.insertAfter(filler, anchor);
      } else {
        rng.nativeRange().insertNode(filler);
      }
      return pending.reduce((result, [command, value2]) => (command === "foreColor" || command === "backColor" ? setColor(result, command, value2, this.options.styleWithCSS) : toggle(result, command, this.options.styleWithCSS)) || result, range.createFromNode(filler));
    }
    fontStyling(target, value2) {
      let rng = this.getLastRange();
      if (rng !== "") {
        this.$editor.find(".note-status-output").html("");
        const isCollapsed = rng.isCollapsed();
        rng = isCollapsed ? this.insertFiller(rng) : rng;
        rng = mergeTexts(setStyle(rng, target, String(value2)) || rng, this.editable).select();
        this.setLastRange(rng);
        if (isCollapsed) {
          this.$editable.data(KEY_BOGUS, rng.sc.parentNode);
        }
      } else {
        const noteStatusOutput = Date.now();
        this.$editor.find(".note-status-output").html('<div id="note-status-output-' + noteStatusOutput + '" class="alert alert-info">' + this.lang.output.noSelection + "</div>");
        setTimeout(function() {
          $__default.default("#note-status-output-" + noteStatusOutput).remove();
        }, 5e3);
      }
    }
    /**
     * unlink
     *
     * @type command
     */
    unlink() {
      let rng = this.getLastRange();
      if (rng.isOnAnchor()) {
        const anchor = dom.ancestor(rng.sc, dom.isAnchor);
        rng = range.createFromNode(anchor);
        rng.select();
        this.setLastRange();
        this.beforeCommand();
        this.setLastRange(unlink(anchor).select());
        this.triggerInput("unlink", true);
        this.afterCommand();
      }
    }
    /**
     * returns link info
     *
     * @return {Object}
     * @return {WrappedRange} return.range
     * @return {String} return.text
     * @return {Boolean} [return.isNewWindow=true]
     * @return {String} [return.url=""]
     */
    getLinkInfo() {
      if (!this.hasFocus()) {
        this.focus();
      }
      const rng = this.getLastRange().expand(dom.isAnchor);
      const $anchor = $__default.default(lists.head(rng.nodes(dom.isAnchor)));
      const linkInfo = {
        range: rng,
        text: rng.toString(),
        url: $anchor.length ? $anchor.attr("href") : ""
      };
      if ($anchor.length) {
        linkInfo.isNewWindow = $anchor.attr("target") === "_blank";
      }
      return linkInfo;
    }
    addRow(position2) {
      const rng = this.getLastRange(this.$editable);
      if (rng.isCollapsed() && rng.isOnCell()) {
        this.beforeCommand();
        this.table.addRow(rng, position2);
        this.afterCommand();
      }
    }
    addCol(position2) {
      const rng = this.getLastRange(this.$editable);
      if (rng.isCollapsed() && rng.isOnCell()) {
        this.beforeCommand();
        this.table.addCol(rng, position2);
        this.afterCommand();
      }
    }
    deleteRow() {
      const rng = this.getLastRange(this.$editable);
      if (rng.isCollapsed() && rng.isOnCell()) {
        this.beforeCommand();
        this.table.deleteRow(rng);
        this.afterCommand();
      }
    }
    deleteCol() {
      const rng = this.getLastRange(this.$editable);
      if (rng.isCollapsed() && rng.isOnCell()) {
        this.beforeCommand();
        this.table.deleteCol(rng);
        this.afterCommand();
      }
    }
    deleteTable() {
      const rng = this.getLastRange(this.$editable);
      if (rng.isCollapsed() && rng.isOnCell()) {
        this.beforeCommand();
        this.table.deleteTable(rng);
        this.afterCommand();
      }
    }
    /** Merge the selected cells of a table. */
    mergeCells() {
      const cells = this.context.invoke("cellSelection.getCells") || [];
      if (this.table.canMerge(cells)) {
        this.beforeCommand();
        const cell = this.table.mergeCells(cells);
        this.setLastRange(this.table.createRangeAtEnd(cell).select());
        this.afterCommand();
      }
    }
    /** Split the merged cell at the caret, or those among the selected cells. */
    splitCell() {
      const cells = this.context.invoke("cellSelection.getCells") || [];
      const merged = cells.filter((cell) => this.table.canSplit(cell));
      if (merged.length) {
        this.beforeCommand();
        merged.forEach((cell) => this.table.splitCell(cell));
        this.afterCommand();
      }
    }
    /**
     * @param {Position} pos
     * @param {jQuery} $target - target element
     * @param {Boolean} [bKeepRatio] - keep ratio
     */
    resizeTo(pos, $target, bKeepRatio) {
      let imageSize;
      if (bKeepRatio) {
        const newRatio = pos.y / pos.x;
        const ratio = $target.data("ratio");
        imageSize = {
          width: ratio > newRatio ? pos.x : pos.y / ratio,
          height: ratio > newRatio ? pos.x * ratio : pos.y
        };
      } else {
        imageSize = {
          width: pos.x,
          height: pos.y
        };
      }
      $target.css(imageSize);
    }
    /**
     * returns whether editable area has focus or not.
     */
    hasFocus() {
      return this.$editable.is(":focus");
    }
    /**
     * set focus
     */
    focus() {
      if (!this.hasFocus()) {
        this.$editable.trigger("focus");
      }
    }
    /**
     * returns whether contents is empty or not.
     * @return {Boolean}
     */
    isEmpty() {
      return dom.isEmpty(this.$editable[0]) || dom.emptyPara === this.$editable.html();
    }
    /**
     * Removes all contents and restores the editable instance to an _emptyPara_.
     */
    empty() {
      this.context.invoke("code", dom.emptyPara);
    }
    /**
     * normalize content
     */
    normalizeContent() {
      this.$editable[0].normalize();
      const last2 = this.lastRange;
      if (last2 && !(this.editable.contains(last2.sc) && this.editable.contains(last2.ec))) {
        this.setLastRange();
      }
    }
  }
  const ALLOWED_TAGS = /* @__PURE__ */ new Set([
    "a",
    "abbr",
    "address",
    "article",
    "aside",
    "b",
    "bdi",
    "bdo",
    "big",
    "blockquote",
    "br",
    "caption",
    "center",
    "cite",
    "code",
    "col",
    "colgroup",
    "dd",
    "del",
    "dfn",
    "div",
    "dl",
    "dt",
    "em",
    "figcaption",
    "figure",
    "font",
    "footer",
    "h1",
    "h2",
    "h3",
    "h4",
    "h5",
    "h6",
    "header",
    "hr",
    "i",
    "img",
    "ins",
    "kbd",
    "li",
    "main",
    "mark",
    "nav",
    "ol",
    "p",
    "pre",
    "q",
    "s",
    "samp",
    "section",
    "small",
    "span",
    "strike",
    "strong",
    "sub",
    "sup",
    "table",
    "tbody",
    "td",
    "tfoot",
    "th",
    "thead",
    "time",
    "tr",
    "tt",
    "u",
    "ul",
    "var",
    "wbr"
  ]);
  const ALLOWED_ATTRIBUTES = /* @__PURE__ */ new Set([
    "align",
    "alt",
    "bgcolor",
    "border",
    "cellpadding",
    "cellspacing",
    "class",
    "color",
    "colspan",
    "datetime",
    "dir",
    "face",
    "height",
    "lang",
    "nowrap",
    "reversed",
    "rowspan",
    "scope",
    "size",
    "span",
    "start",
    "style",
    "target",
    "title",
    "type",
    "valign",
    "value",
    "width"
  ]);
  const ALLOWED_URLS = {
    a: { href: /^(?:https?|ftp|mailto|tel|sms|xmpp):/i },
    img: { src: /^(?:https?:|blob:|data:image\/)/i }
  };
  const REMOVED_WITH_CONTENTS = [
    "applet",
    "audio",
    "canvas",
    "embed",
    "iframe",
    "input",
    "math",
    "noembed",
    "noframes",
    "noscript",
    "object",
    "script",
    "select",
    "style",
    "svg",
    "template",
    "textarea",
    "title",
    "video",
    "xml",
    "xmp"
  ].join(",");
  function isAllowedUrl(url, pattern) {
    try {
      return pattern.test(new URL(url, "http://localhost/").href);
    } catch (e) {
      return false;
    }
  }
  function isAllowedAttribute(tagName, { name, value: value2 }) {
    const pattern = (ALLOWED_URLS[tagName] || {})[name];
    return pattern ? isAllowedUrl(value2, pattern) : ALLOWED_ATTRIBUTES.has(name);
  }
  function sanitize(markup, prepare) {
    const { body } = new DOMParser().parseFromString("", "text/html");
    body.innerHTML = markup;
    if (prepare) {
      prepare(body);
    }
    body.querySelectorAll("[form]").forEach((node) => node.removeAttribute("form"));
    body.querySelectorAll(REMOVED_WITH_CONTENTS).forEach((node) => node.remove());
    Array.from(body.querySelectorAll("*")).reverse().forEach((node) => {
      if (!ALLOWED_TAGS.has(node.localName) || node.hasAttribute("is")) {
        node.replaceWith(...node.childNodes);
        return;
      }
      Array.from(node.attributes).filter((attribute) => !isAllowedAttribute(node.localName, attribute)).forEach((attribute) => node.removeAttributeNode(attribute));
      if (node.hasAttribute("target")) {
        node.setAttribute("rel", "noopener");
      }
    });
    const walker = document.createTreeWalker(body, NodeFilter.SHOW_COMMENT);
    const comments = [];
    while (walker.nextNode()) {
      comments.push(walker.currentNode);
    }
    comments.forEach((node) => node.remove());
    ["firstChild", "lastChild"].forEach((edge) => {
      while (dom.isText(body[edge]) && !body[edge].data.trim()) {
        body[edge].remove();
      }
    });
    return body;
  }
  const OFFICE_MARKS = [
    // Microsoft Office: Word, Excel, Outlook and others
    "html[xmlns\\:o]",
    'meta[name="ProgId" i]',
    'meta[name="Generator" i][content^="Microsoft" i]',
    "o\\:p",
    // Google Docs and Sheets
    '[id^="docs-internal-guid"]',
    "google-sheets-html-origin"
  ].join(",");
  const TAGS = {
    b: "b",
    strong: "b",
    i: "i",
    em: "i",
    u: "u",
    ins: "u",
    s: "s",
    strike: "s",
    del: "s",
    sub: "sub",
    sup: "sup",
    code: "code"
  };
  const TAG_ORDER = ["b", "i", "u", "s", "sub", "sup", "code"];
  const TRANSPARENT_BLOCK = /^(?:address|article|aside|center|dd|div|dl|dt|figcaption|figure|footer|header|main|nav|section)$/;
  const DEFAULT_COLOR = /^(?:black|windowtext|initial|rgb\(0, 0, 0\))$/;
  const DEFAULT_LINK_COLOR = /^(?:blue|rgb\((?:0, 0, 255|5, 99, 193|17, 85, 204|70, 120, 134)\))$/;
  const DEFAULT_BACKGROUND = /^(?:transparent|white|window|initial|rgba\(0, 0, 0, 0\)|rgb\(255, 255, 255\))$/;
  const LIST_TYPES = {
    "alpha-lower": "a",
    "alpha-upper": "A",
    "roman-lower": "i",
    "roman-upper": "I",
    // Word
    "lower-alpha": "a",
    "upper-alpha": "A",
    "lower-latin": "a",
    "upper-latin": "A",
    "lower-roman": "i",
    "upper-roman": "I"
  };
  function styleSheets(source) {
    return Array.from(source.querySelectorAll("style")).map((node) => node.sheet).filter((sheet) => !!sheet);
  }
  function splitSelectors(text) {
    const count = (part, bracket) => part.split(bracket).length;
    const isOpen = (part) => count(part, "(") !== count(part, ")") || count(part, "[") !== count(part, "]") || part.endsWith("\\");
    return text.split(",").reduce((parts, part) => {
      const last2 = parts[parts.length - 1];
      return last2 && isOpen(last2) ? [...parts.slice(0, -1), `${last2},${part}`] : [...parts, part];
    }, []);
  }
  function specificityOf(selector) {
    const count = (pattern) => (selector.match(pattern) || []).length;
    return count(/#[\w-]+/g) * 1e6 + count(/\.[\w-]+|\[[^\]]*\]|[^:]:[\w-]+/g) * 1e3 + count(/(?:^|[\s>+~])[a-z][\w-]*/gi);
  }
  function inlineStyles(contents2, sheets, isUsed) {
    const rules = sheets.reduce((all2, sheet) => all2.concat(Array.from(sheet.cssRules)), []).filter((rule) => rule instanceof CSSStyleRule && (!isUsed || isUsed(rule.selectorText))).reduce((all2, { selectorText, style }) => all2.concat(splitSelectors(selectorText).map((selector) => ({ selector, style }))), []);
    rules.reverse().sort((a, b) => specificityOf(b.selector) - specificityOf(a.selector));
    ["important", ""].forEach((priority) => rules.forEach((rule) => {
      contents2.querySelectorAll(rule.selector).forEach(({ style }) => {
        if (style instanceof CSSStyleDeclaration) {
          Array.from(rule.style).filter((name) => rule.style.getPropertyPriority(name) === priority).filter((name) => priority ? !style.getPropertyPriority(name) : !style.getPropertyValue(name)).forEach((name) => style.setProperty(name, rule.style.getPropertyValue(name), priority));
        }
      });
    }));
  }
  function parseMarker(marker, type) {
    const letters = marker.toLowerCase();
    if (/^i$/i.test(type || "")) {
      const values = letters.split("").map((letter) => ({ i: 1, v: 5, x: 10, l: 50, c: 100, d: 500, m: 1e3 })[letter]);
      return values.reduce((sum2, value2, idx) => sum2 + (value2 < values[idx + 1] ? -value2 : value2), 0);
    }
    if (/^a$/i.test(type || "")) {
      return (letters.length - 1) * 26 + letters.charCodeAt(0) - 96;
    }
    return Number(marker);
  }
  function cleanPage(markup) {
    const sheets = styleSheets(new DOMParser().parseFromString(markup, "text/html"));
    return sanitize(markup, (body) => inlineStyles(body, sheets));
  }
  function listFormats(source) {
    const formats = {};
    source.querySelectorAll("style").forEach((node) => {
      node.textContent.split("}").forEach((rule) => {
        const [selector, declarations = ""] = rule.split("{");
        const match = /@list\s+(l\d+:level\d+)\s*$/.exec(selector);
        if (match) {
          formats[match[1]] = (/mso-level-number-format:\s*([\w-]+)/.exec(declarations) || [])[1] || "decimal";
        }
      });
    });
    return formats;
  }
  function cleanOffice(markup) {
    const source = new DOMParser().parseFromString(markup, "text/html");
    if (!source.querySelector(OFFICE_MARKS)) {
      return null;
    }
    const contents2 = sanitize(markup);
    const msoStyles = /* @__PURE__ */ new Map();
    contents2.querySelectorAll('[style*="mso-" i], br[style]').forEach((node) => msoStyles.set(node, node.getAttribute("style")));
    inlineStyles(contents2, styleSheets(source), (selector) => /\.(?!mso)[\w-]+$/i.test(selector));
    const formats = listFormats(source);
    const inert = contents2.ownerDocument;
    const create2 = (tagName) => inert.createElement(tagName);
    const scratch = create2("span");
    function parseColor(value2) {
      scratch.style.color = "";
      scratch.style.color = value2 || "";
      return scratch.style.color;
    }
    function formatOf(node, format) {
      const { style, localName } = node;
      const isCell2 = /^t[dh]$/.test(localName);
      const tags = __spreadValues({}, format.tags);
      const next2 = __spreadProps(__spreadValues({}, format), { tags });
      if (TAGS[localName]) {
        tags[TAGS[localName]] = true;
      }
      if (style.fontWeight && !/^h[1-6]$/.test(localName)) {
        tags.b = /^(?:bold|bolder|[6-9]00)$/.test(style.fontWeight);
      }
      if (style.fontStyle) {
        tags.i = /^(?:italic|oblique)/.test(style.fontStyle);
      }
      const decoration = style.textDecorationLine || style.textDecoration;
      tags.u = tags.u || decoration.includes("underline");
      tags.s = tags.s || decoration.includes("line-through");
      if (/^su[bp](?:er)?$/.test(style.verticalAlign) && !isCell2) {
        tags[style.verticalAlign.slice(0, 3)] = true;
      }
      const color = style.color || parseColor(node.getAttribute("color"));
      if (color && !/^(?:inherit|currentcolor)$/i.test(color)) {
        next2.color = DEFAULT_COLOR.test(color) ? void 0 : color;
      }
      const background = style.backgroundColor || parseColor(node.getAttribute("bgcolor"));
      if (background && background !== "inherit") {
        next2.background = DEFAULT_BACKGROUND.test(background) ? void 0 : background;
      }
      if (node.dir) {
        next2.isRtl = node.dir === "rtl";
      }
      const align = style.textAlign || (/^(?:hr|img|table)$/.test(localName) ? "" : node.getAttribute("align") || "");
      if (align) {
        const isKept = /^(?:left|right|center|justify)$/i.test(align) && align !== (next2.isRtl ? "right" : "left");
        next2.align = isKept ? align.toLowerCase() : void 0;
      }
      if (localName === "pre") {
        next2.whiteSpace = "pre";
      } else if (style.whiteSpace) {
        next2.whiteSpace = style.whiteSpace;
      }
      if (localName === "a") {
        const href = node.getAttribute("href") || "";
        next2.href = /^[a-z][\w+.-]*:/i.test(href.trim()) ? href : void 0;
      }
      return next2;
    }
    const createFlow = (box) => ({ box, para: null, chain: [], isAfterSpace: true, lists: [] });
    function openPara(flow2, tagName, format) {
      const para = create2(tagName);
      if (format.align) {
        para.style.textAlign = format.align;
      }
      if (format.isRtl) {
        para.dir = "rtl";
      }
      flow2.box.append(para);
      Object.assign(flow2, { para, chain: [], isAfterSpace: true, lists: [] });
      return para;
    }
    function closePara(flow2) {
      const { para } = flow2;
      flow2.para = null;
      flow2.isAfterSpace = true;
      if (!para) {
        return;
      }
      if (!para.hasChildNodes()) {
        para.remove();
      } else if (!para.textContent.trim() && !para.querySelector("img")) {
        para.textContent = "";
        para.append(create2("br"));
      }
    }
    function append(node, flow2, format) {
      var _a, _b;
      const para = flow2.para || openPara(flow2, "p", format);
      const { href } = format;
      const color = href && DEFAULT_LINK_COLOR.test(format.color || "") ? void 0 : format.color;
      const wrappers = TAG_ORDER.filter((tag) => format.tags[tag] && !(tag === "u" && href)).map((tag) => ({ key: tag, node: create2(tag) }));
      if (href) {
        const link = create2("a");
        link.setAttribute("href", href);
        wrappers.unshift({ key: `a ${href}`, node: link });
      }
      if (color || format.background) {
        const span = create2("span");
        span.style.color = color || "";
        span.style.backgroundColor = format.background || "";
        wrappers.push({ key: `span ${span.getAttribute("style")}`, node: span });
      }
      let depth = 0;
      while (depth < wrappers.length && ((_a = flow2.chain[depth]) == null ? void 0 : _a.key) === wrappers[depth].key) {
        depth++;
      }
      flow2.chain = flow2.chain.slice(0, depth);
      wrappers.slice(depth).forEach((wrapper) => {
        var _a2;
        (((_a2 = flow2.chain[flow2.chain.length - 1]) == null ? void 0 : _a2.node) || para).append(wrapper.node);
        flow2.chain.push(wrapper);
      });
      (((_b = flow2.chain[flow2.chain.length - 1]) == null ? void 0 : _b.node) || para).append(node);
    }
    function appendText(text, flow2, format) {
      var _a;
      if (format.whiteSpace !== "pre" || ((_a = flow2.para) == null ? void 0 : _a.localName) !== "pre") {
        if (/^(?:pre|break-spaces)/.test(format.whiteSpace || "")) {
          text = text.replace(/\t/g, "    ").replace(/\n/g, " ").replace(/ (?= )/g, "\xA0");
          text = flow2.isAfterSpace ? text.replace(/^ /, "\xA0") : text;
        } else {
          text = text.replace(/[ \t\r\n\f]+/g, " ");
          text = flow2.isAfterSpace ? text.replace(/^ /, "") : text;
        }
      }
      if (text) {
        append(inert.createTextNode(text), flow2, format);
        flow2.isAfterSpace = / $/.test(text);
      }
    }
    function unwrapPara(node) {
      const [first2, ...others] = Array.from(node.childNodes);
      if (first2 instanceof HTMLParagraphElement && others.every((other) => /^[OU]L$/.test(other.nodeName))) {
        if (first2.style.textAlign) {
          node.style.textAlign = first2.style.textAlign;
        }
        if (first2.dir) {
          node.dir = first2.dir;
        }
        first2.replaceWith(...first2.childNodes);
      }
    }
    function fillBox(box, node, format) {
      const flow2 = createFlow(box);
      walk(node, flow2, __spreadProps(__spreadValues({}, format), { align: void 0 }));
      closePara(flow2);
      unwrapPara(box);
      if (!box.hasChildNodes()) {
        box.append(create2("br"));
      }
      if (format.align && !box.style.textAlign) {
        box.style.textAlign = format.align;
      }
    }
    function createList(isOrdered, type, start) {
      const list = create2(isOrdered ? "ol" : "ul");
      if (isOrdered && type) {
        list.setAttribute("type", type);
      }
      if (isOrdered && start > 1) {
        list.setAttribute("start", String(start));
      }
      return list;
    }
    function appendListPara(node, flow2, format, [, id, depth, override]) {
      var _a, _b;
      const { lists: lists2, box } = flow2;
      const level = Number(depth);
      const marker = Array.from(node.querySelectorAll("span")).filter((span) => isMarker(span)).map((span) => span.textContent.replace(/[\s\u00a0]+/g, ""))[0] || "";
      const number = ((_a = /(\d+|[a-z]+)[^\da-z]*$/i.exec(marker)) == null ? void 0 : _a[1]) || "";
      const isNumbered = number !== "" && /[\d.)]/.test(marker);
      const numberFormat = formats[`${id}:level${level}`] || (isNumbered ? "decimal" : "bullet");
      const isOrdered = !/^(?:bullet|image|none)$/.test(numberFormat);
      const key2 = isOrdered ? `${id} ${override}` : "";
      closePara(flow2);
      while (lists2.length && lists2[lists2.length - 1].level > level) {
        lists2.pop();
      }
      if (lists2.length && lists2[lists2.length - 1].level === level && lists2[lists2.length - 1].key !== key2) {
        lists2.pop();
      }
      if (!lists2.length || lists2[lists2.length - 1].level < level) {
        const type = LIST_TYPES[numberFormat];
        const list = createList(isOrdered, type, parseMarker(number, type));
        (((_b = lists2[lists2.length - 1]) == null ? void 0 : _b.node.lastElementChild) || box).append(list);
        lists2.push({ key: key2, level, node: list });
      }
      const item = create2("li");
      lists2[lists2.length - 1].node.append(item);
      fillBox(item, node, format);
    }
    function fillList(list, node, format) {
      node.childNodes.forEach((child) => {
        if (!(child instanceof HTMLElement)) {
          return;
        }
        const isList2 = /^[ou]l$/.test(child.localName);
        if (isList2 && list.lastElementChild) {
          appendList2(child, list.lastElementChild, format);
        } else if (isList2) {
          fillList(list, child, formatOf(child, format));
        } else {
          const item = create2("li");
          list.append(item);
          fillBox(item, child, formatOf(child, format));
        }
      });
    }
    function appendList2(node, box, format) {
      var _a, _b;
      const type = node.style.listStyleType || ((_a = node.querySelector("li")) == null ? void 0 : _a.style.listStyleType) || "";
      const typeAttribute = (_b = /^[aAiI]$/.exec(node.getAttribute("type") || "")) == null ? void 0 : _b[0];
      const list = createList(node.localName === "ol", LIST_TYPES[type] || typeAttribute, Number(node.getAttribute("start")));
      fillList(list, node, formatOf(node, format));
      if (list.hasChildNodes()) {
        box.append(list);
      }
    }
    function fillTable(target, node, format) {
      Array.from(node.children).forEach((child) => {
        if (!(child instanceof HTMLElement) || child.style.display === "none" || /^col(?:group)?$/.test(child.localName)) {
          return;
        }
        const next2 = formatOf(child, format);
        const copy2 = create2(child.localName);
        target.append(copy2);
        if (/^t[dh]$/.test(child.localName)) {
          ["colspan", "rowspan"].forEach((name) => {
            const span = parseInt(child.getAttribute(name) || "", 10);
            if (span > 1) {
              copy2.setAttribute(name, String(span));
            }
          });
          copy2.style.backgroundColor = next2.background || "";
          fillBox(copy2, child, __spreadProps(__spreadValues({}, next2), { background: void 0 }));
        } else if (child.localName === "caption") {
          fillBox(copy2, child, next2);
        } else {
          fillTable(copy2, child, next2);
          if (!copy2.hasChildNodes()) {
            copy2.remove();
          }
        }
      });
    }
    function appendTable(node, flow2, format) {
      const table = create2("table");
      const cell = node.querySelector("td, th");
      const isBordered = Number(node.getAttribute("border")) > 0 || !!cell && /solid|double|dotted|dashed/.test(cell.style.borderTopStyle + cell.style.borderBottomStyle);
      if (isBordered) {
        table.setAttribute("border", "1");
        table.style.borderCollapse = "collapse";
      }
      if (format.isRtl) {
        table.dir = "rtl";
      }
      fillTable(table, node, format);
      if (table.hasChildNodes()) {
        flow2.box.append(table);
      }
    }
    const isMarker = (node) => /mso-list:\s*ignore/i.test(msoStyles.get(node) || "");
    const breakLines = [];
    function walk(parent, flow2, format) {
      parent.childNodes.forEach((node) => {
        if (node instanceof Text) {
          const isSpace = node.data === "\xA0" && node.parentElement.className === "Apple-converted-space";
          appendText(isSpace ? " " : node.data, flow2, format);
        } else if (node instanceof HTMLElement) {
          walkElement(node, flow2, format);
        }
      });
    }
    function walkElement(node, flow2, format) {
      var _a;
      const { localName } = node;
      const msoStyle = msoStyles.get(node) || "";
      const next2 = formatOf(node, format);
      if (node.style.display === "none" || /mso-(?:special-character:\s*comment|element:\s*comment-list)/i.test(msoStyle)) {
        return;
      }
      if (isMarker(node)) {
        if (/^h[1-6]$/.test(((_a = flow2.para) == null ? void 0 : _a.localName) || "")) {
          appendText(node.textContent.replace(/[\s\u00a0]+/g, " ").trim() + " ", flow2, format);
        }
        return;
      }
      if (localName === "br") {
        if (node.className === "Apple-interchange-newline" || /page-break-before:\s*always|section-break/i.test(msoStyle)) {
          return;
        }
        if (flow2.para) {
          append(create2("br"), flow2, format);
          flow2.isAfterSpace = true;
        } else {
          const para = openPara(flow2, "p", format);
          para.append(create2("br"));
          closePara(flow2);
          breakLines.push(para);
        }
        return;
      }
      if (localName === "img") {
        const src = (node.getAttribute("src") || "").trim();
        if (/^(?:https?:|blob:|data:)/i.test(src)) {
          const image = create2("img");
          image.setAttribute("src", src);
          ["alt", "width", "height"].filter((name) => node.getAttribute(name)).forEach((name) => image.setAttribute(name, node.getAttribute(name)));
          append(image, flow2, __spreadProps(__spreadValues({}, format), { tags: {}, color: void 0, background: void 0 }));
          flow2.isAfterSpace = false;
        }
        return;
      }
      const listPara = localName === "p" && /mso-list:\s*(l\d+)\s+level(\d+)(?:\s+(lfo\d+))?/i.exec(msoStyle);
      if (listPara) {
        appendListPara(node, flow2, next2, listPara);
      } else if (/^(?:p|h[1-6]|pre)$/.test(localName)) {
        closePara(flow2);
        openPara(flow2, localName, next2);
        walk(node, flow2, next2);
        closePara(flow2);
      } else if (/^(?:hr|[ou]l|table|blockquote)$/.test(localName)) {
        closePara(flow2);
        flow2.lists = [];
        if (localName === "hr") {
          flow2.box.append(create2("hr"));
        } else if (localName === "table") {
          appendTable(node, flow2, next2);
        } else if (localName === "blockquote") {
          const quote = createFlow(create2("blockquote"));
          flow2.box.append(quote.box);
          walk(node, quote, next2);
          closePara(quote);
        } else {
          appendList2(node, flow2.box, format);
        }
      } else if (TRANSPARENT_BLOCK.test(localName)) {
        closePara(flow2);
        walk(node, flow2, next2);
        closePara(flow2);
      } else {
        walk(node, flow2, next2);
      }
    }
    const result = create2("div");
    const flow = createFlow(result);
    walk(contents2, flow, { tags: {} });
    closePara(flow);
    while (result.lastElementChild && breakLines.includes(result.lastElementChild)) {
      result.lastElementChild.remove();
    }
    const [first] = Array.from(result.children);
    if (result.children.length === 1 && !first.attributes.length && first.textContent.trim()) {
      unwrapPara(result);
    }
    return result;
  }
  function lastLeaf(root) {
    for (let node = root.lastChild; node; node = node.previousSibling) {
      if (dom.isElement(node)) {
        return dom.isVoid(node) ? node : lastLeaf(node) || node;
      }
      if (dom.isText(node) && node.data.trim()) {
        return node;
      }
    }
    return null;
  }
  const isBlock = (node) => dom.isPara(node) || dom.isCell(node);
  const isBlank = (node) => !node.textContent.trim() && Array.from(node.querySelectorAll("*")).every((child) => dom.isBR(child) || dom.isInline(child) && !dom.isVoid(child));
  function findLineStart(markup) {
    const { body } = new DOMParser().parseFromString(markup, "text/html");
    let end = lastLeaf(body);
    const isEnd = dom.isBR(end) ? end.className === "Apple-interchange-newline" || dom.isPara(end.parentNode) && /<br[^>]*>(?:\s|<!--EndFragment-->|<\/body>|<\/html>)*$/i.test(markup) : dom.isPara(end) && !end.textContent;
    if (!isEnd) {
      return null;
    }
    while (end.parentNode !== body && lastLeaf(end.parentNode) === end && end.parentNode.childNodes.length === 1) {
      end = end.parentNode;
    }
    end.parentNode.removeChild(end);
    const last2 = lastLeaf(body);
    if (!last2 || dom.isBR(last2) && (!last2.previousSibling || dom.isBR(last2.previousSibling))) {
      return null;
    }
    return body.children.length === 1 && body.children[0].nodeName === "P" ? "paragraph" : "other";
  }
  function watchLineEnd(editable2, isParagraph) {
    const target = range.create();
    const line = target && dom.ancestor(target.sc, isBlock);
    const nodes = new Set(editable2.querySelectorAll("*"));
    const next2 = target && (dom.isText(target.sc) ? target.so === target.sc.length ? target.sc.nextSibling : null : target.sc.childNodes[target.so]);
    const filler = dom.isBR(next2) && !next2.nextSibling ? next2 : null;
    return () => {
      const rng = range.create();
      if (!rng || !rng.isCollapsed() || !editable2.contains(rng.sc)) {
        return;
      }
      const start = dom.isPara(rng.sc) && !rng.sc.hasChildNodes() || dom.isBR(rng.sc) ? rng.sc : rng.sc.childNodes[rng.so];
      const isLineBreak = dom.isBR(start);
      if (!isLineBreak && start !== rng.sc || nodes.has(start) && !(line == null ? void 0 : line.contains(start))) {
        return;
      }
      let last2 = start.previousSibling;
      if (isLineBreak && dom.isBR(last2)) {
        const before = last2.previousSibling;
        if (!before || dom.isBR(before)) {
          return;
        }
        last2.remove();
        if (!start.nextSibling) {
          start.remove();
        }
        last2 = before;
      } else {
        let empty = start;
        while (empty.parentNode !== editable2 && !dom.isCell(empty.parentNode) && empty.parentNode.childNodes.length === 1) {
          empty = empty.parentNode;
        }
        last2 = empty.previousSibling;
        if (empty === start && isLineBreak || !last2) {
          return;
        }
        empty.parentNode.removeChild(empty);
        const rest = [line, dom.ancestor(filler, dom.isPara)].find((node) => node && dom.isPara(node) && editable2.contains(node) && isBlank(node));
        if (rest && rest !== last2) {
          rest.remove();
        } else if (filler && filler === last2.nextSibling) {
          filler.remove();
        }
        last2 = isParagraph ? joinLine(last2, line, filler) : last2;
      }
      while (last2.lastChild) {
        last2 = last2.lastChild;
        while (dom.isList(last2) && nodes.has(last2) && last2.previousSibling) {
          last2 = last2.previousSibling;
        }
      }
      if (dom.isBR(last2) && last2.previousSibling) {
        range.createFromNodeBefore(last2).select();
      } else {
        range.createFromNodeAfter(last2).select();
      }
    };
  }
  function joinLine(para, line, filler) {
    const { previousSibling, parentNode } = para;
    if (!(para instanceof HTMLParagraphElement) || para === line || para.attributes.length || !para.lastChild) {
      return para;
    }
    const last2 = para.lastChild;
    if (previousSibling && previousSibling === line) {
      if (filler && filler === line.lastChild) {
        line.removeChild(filler);
      }
      line.append(...para.childNodes);
      para.remove();
      return last2;
    }
    if (parentNode === line && (!previousSibling || dom.isInline(previousSibling))) {
      if (filler && filler === previousSibling) {
        line.removeChild(filler);
      }
      para.replaceWith(...para.childNodes);
      return last2;
    }
    return para;
  }
  class Clipboard {
    constructor(context) {
      this.context = context;
      this.options = context.options;
      this.$editable = context.layoutInfo.editable;
    }
    initialize() {
      this.$editable.on("paste", this.pasteByEvent.bind(this));
    }
    /**
     * paste by clipboard event
     *
     * @param {Event} event
     */
    pasteByEvent(event) {
      if (this.context.isDisabled()) {
        return;
      }
      const clipboardData = event.originalEvent.clipboardData;
      if (clipboardData && clipboardData.items && clipboardData.items.length) {
        const clipboardFiles = clipboardData.files;
        const clipboardText = clipboardData.getData("Text");
        const hasImage = clipboardFiles.length > 0 && this.options.allowClipboardImagePasting;
        const isPrevented = event.originalEvent.defaultPrevented;
        if (!isPrevented) {
          const contents2 = this.options.cleanPaste && this.clean(clipboardData.getData("text/html"), hasImage);
          if (contents2) {
            event.preventDefault();
            if (contents2.hasChildNodes()) {
              this.context.invoke("editor.pasteContents", contents2);
            }
            return;
          }
        }
        if (hasImage) {
          this.context.invoke("editor.insertImagesOrCallback", clipboardFiles);
          event.preventDefault();
        }
        const added = clipboardText.length - (this.context.invoke("cellSelection.getTextLength") || 0);
        if (clipboardText.length > 0 && this.context.invoke("editor.isLimited", added)) {
          event.preventDefault();
        } else if (!isPrevented && !hasImage) {
          this.context.invoke("cellSelection.replace");
          const copied = findLineStart(clipboardData.getData("text/html"));
          if (copied) {
            const removeLine = watchLineEnd(this.$editable[0], copied === "paragraph");
            this.$editable.off("input.lineEnd").one("input.lineEnd", () => {
              removeLine();
              this.context.invoke("editor.setLastRange");
            });
          }
        }
      } else if (window.clipboardData) {
        let text = window.clipboardData.getData("text");
        if (this.context.invoke("editor.isLimited", text.length)) {
          event.preventDefault();
        }
      }
      setTimeout(() => {
        this.$editable.off("input.lineEnd");
        this.context.invoke("editor.afterCommand");
      }, 10);
    }
    /**
     * @param {String} markup
     * @param {Boolean} hasImage - whether there is an image to paste instead
     * @return {HTMLElement|null} contents to insert, or null to go on as if there
     *   was no markup
     */
    clean(markup, hasImage) {
      if (!markup) {
        return null;
      }
      const contents2 = cleanOffice(markup);
      if (contents2) {
        return hasImage && !contents2.textContent.trim() && !contents2.querySelector("table, hr") ? null : contents2;
      }
      return env.isFF && !hasImage && /<style/i.test(markup) ? cleanPage(markup) : null;
    }
  }
  class Dropzone {
    constructor(context) {
      this.context = context;
      this.$eventListener = $__default.default(document);
      this.$editor = context.layoutInfo.editor;
      this.$editable = context.layoutInfo.editable;
      this.options = context.options;
      this.lang = this.options.langInfo;
      this.documentEventHandlers = {};
      this.$dropzone = $__default.default([
        '<div class="note-dropzone">',
        '<div class="note-dropzone-message"></div>',
        "</div>"
      ].join("")).prependTo(this.$editor);
    }
    /**
     * attach Drag and Drop Events
     */
    initialize() {
      if (this.options.disableDragAndDrop) {
        this.documentEventHandlers.onDrop = (e) => {
          e.preventDefault();
        };
        this.$eventListener = this.$dropzone;
        this.$eventListener.on("drop", this.documentEventHandlers.onDrop);
      } else {
        this.attachDragAndDropEvent();
      }
    }
    /**
     * attach Drag and Drop Events
     */
    attachDragAndDropEvent() {
      let collection = $__default.default();
      const $dropzoneMessage = this.$dropzone.find(".note-dropzone-message");
      this.documentEventHandlers.onDragenter = (e) => {
        const isCodeview = this.context.invoke("codeview.isActivated");
        const hasEditorSize = this.$editor.width() > 0 && this.$editor.height() > 0;
        if (!isCodeview && !collection.length && hasEditorSize) {
          this.$editor.addClass("dragover");
          this.$dropzone.width(this.$editor.width());
          this.$dropzone.height(this.$editor.height());
          $dropzoneMessage.text(this.lang.image.dragImageHere);
        }
        collection = collection.add(e.target);
      };
      this.documentEventHandlers.onDragleave = (e) => {
        collection = collection.not(e.target);
        if (!collection.length || e.target.nodeName === "BODY") {
          collection = $__default.default();
          this.$editor.removeClass("dragover");
        }
      };
      this.documentEventHandlers.onDrop = () => {
        collection = $__default.default();
        this.$editor.removeClass("dragover");
      };
      this.$eventListener.on("dragenter", this.documentEventHandlers.onDragenter).on("dragleave", this.documentEventHandlers.onDragleave).on("drop", this.documentEventHandlers.onDrop);
      this.$dropzone.on("dragenter", () => {
        this.$dropzone.addClass("hover");
        $dropzoneMessage.text(this.lang.image.dropImage);
      }).on("dragleave", () => {
        this.$dropzone.removeClass("hover");
        $dropzoneMessage.text(this.lang.image.dragImageHere);
      });
      this.$dropzone.on("drop", (event) => {
        const dataTransfer = event.originalEvent.dataTransfer;
        event.preventDefault();
        if (this.context.isDisabled()) {
          return;
        }
        if (dataTransfer && dataTransfer.files && dataTransfer.files.length) {
          this.$editable.trigger("focus");
          this.context.invoke("editor.insertImagesOrCallback", dataTransfer.files);
        } else {
          this.insertContents(dataTransfer);
        }
      }).on("dragover", false);
    }
    /**
     * The types are alternatives of the same content, so insert only one: the
     * richest that fits. Other types are not meant to be inserted.
     *
     * @param {DataTransfer} dataTransfer
     */
    insertContents(dataTransfer) {
      const fits = (data) => data && !this.context.invoke("editor.isLimited", data.length);
      const markup = dataTransfer.getData("text/html");
      if (fits(markup)) {
        const contents2 = this.sanitize(markup);
        if (contents2.hasChildNodes()) {
          this.context.invoke("editor.insertContents", contents2);
          return;
        }
      }
      const text = ["text/plain", "text/uri-list"].map((type) => dataTransfer.getData(type)).find(fits);
      if (text) {
        this.context.invoke("editor.pasteText", text.replace(/\r\n?/g, "\n").replace(/\n+$/, ""));
      }
    }
    /**
     * Dropped HTML may come from any page or application, and unlike its own drop
     * or paste, the browser does not sanitize what a script inserts.
     *
     * @param {String} markup
     * @return {HTMLElement}
     */
    sanitize(markup) {
      return sanitize(this.context.invoke("codeview.purify", sanitize(markup).innerHTML));
    }
    destroy() {
      Object.keys(this.documentEventHandlers).forEach((key2) => {
        this.$eventListener.off(key2.slice(2).toLowerCase(), this.documentEventHandlers[key2]);
      });
      this.documentEventHandlers = {};
    }
  }
  function isTrustedIframe(tag, whitelist) {
    return whitelist.some((src) => new RegExp('src="(https?:)?//' + src.replace(/[-\/\\^$*+?.()|[\]{}]/g, "\\$&") + '/(.+)"').test(tag));
  }
  class CodeView {
    constructor(context) {
      this.context = context;
      this.$editor = context.layoutInfo.editor;
      this.$editable = context.layoutInfo.editable;
      this.$codable = context.layoutInfo.codable;
      this.options = context.options;
      this.CodeMirrorConstructor = window.CodeMirror;
      if (this.options.codemirror.CodeMirrorConstructor) {
        this.CodeMirrorConstructor = this.options.codemirror.CodeMirrorConstructor;
      }
    }
    sync(html2) {
      const isCodeview = this.isActivated();
      const CodeMirror = this.CodeMirrorConstructor;
      if (isCodeview) {
        if (html2) {
          if (CodeMirror) {
            this.$codable.data("cmEditor").getDoc().setValue(html2);
          } else {
            this.$codable.val(html2);
          }
        } else {
          if (CodeMirror) {
            this.$codable.data("cmEditor").save();
          }
        }
      }
    }
    initialize() {
      if (!isNamed(this.$codable)) {
        this.$codable.attr("aria-label", this.options.langInfo.options.codeview);
      }
      this.$codable.on("keyup", (event) => {
        if (event.keyCode === key.code.ESCAPE) {
          this.deactivate();
        }
      });
    }
    /**
     * @return {Boolean}
     */
    isActivated() {
      return this.$editor.hasClass("codeview");
    }
    /**
     * toggle codeview
     */
    toggle() {
      if (this.isActivated()) {
        this.deactivate();
      } else {
        this.activate();
      }
      this.context.triggerEvent("codeview.toggled");
    }
    /**
     * purify input value
     * @param value
     * @returns {*}
     */
    purify(value2) {
      const { codeviewFilter, codeviewFilterRegex, codeviewIframeFilter } = this.options;
      if (!codeviewFilter) {
        return value2;
      }
      const whitelist = this.options.codeviewIframeWhitelistSrc.concat(this.options.codeviewIframeWhitelistSrcBase);
      const filter = (markup) => markup.replace(codeviewFilterRegex, "");
      value2 = filter(value2);
      if (codeviewIframeFilter) {
        value2 = value2.replace(/(<iframe.*?>.*?(?:<\/iframe>)?)/gi, function(tag) {
          if (/<.+src(?==?('|"|\s)?)[\s\S]+src(?=('|"|\s)?)[^>]*?>/i.test(tag)) {
            return "";
          }
          return isTrustedIframe(tag, whitelist) ? tag : "";
        });
      }
      if (isScriptAllowed(this.options)) {
        return value2;
      }
      return disarm(value2, (name, src, tag) => {
        if (name === "iframe" && codeviewIframeFilter) {
          return !!src && !isTrustedIframe(`src="${src.replace(/"/g, "%22")}"`, whitelist);
        }
        return !filter(tag).startsWith("<");
      });
    }
    /**
     * activate code view
     */
    activate() {
      var _a;
      const CodeMirror = this.CodeMirrorConstructor;
      this.context.invoke("editor.recordChanges");
      this.$codable.val(dom.html(this.$editable, this.options.prettifyHtml));
      this.$codable.height(this.$editable.height());
      this.context.invoke("toolbar.updateCodeview", true);
      this.context.invoke("airPopover.updateCodeview", true);
      this.$editor.addClass("codeview");
      this.$codable.trigger("focus");
      if (CodeMirror) {
        const cmEditor = CodeMirror.fromTextArea(this.$codable[0], this.options.codemirror);
        const $input = $__default.default(((_a = cmEditor.getInputField) == null ? void 0 : _a.call(cmEditor)) || []);
        if (!isNamed($input)) {
          ["aria-label", "aria-labelledby", "title"].forEach((name) => {
            $input.attr(name, this.$codable.attr(name) || null);
          });
        }
        if (this.options.codemirror.tern) {
          const server = new CodeMirror.TernServer(this.options.codemirror.tern);
          cmEditor.ternServer = server;
          cmEditor.on("cursorActivity", (cm) => {
            server.updateArgHints(cm);
          });
        }
        cmEditor.on("blur", (event) => {
          this.context.triggerEvent("blur.codeview", cmEditor.getValue(), event);
        });
        cmEditor.on("change", () => {
          this.context.triggerEvent("change.codeview", cmEditor.getValue(), cmEditor);
        });
        cmEditor.setSize(null, this.$editable.outerHeight());
        this.$codable.data("cmEditor", cmEditor);
      } else {
        this.$codable.on("blur", (event) => {
          this.context.triggerEvent("blur.codeview", this.$codable.val(), event);
        });
        this.$codable.on("input", () => {
          this.context.triggerEvent("change.codeview", this.$codable.val(), this.$codable);
        });
      }
    }
    /**
     * deactivate code view
     */
    deactivate() {
      const CodeMirror = this.CodeMirrorConstructor;
      if (CodeMirror) {
        const cmEditor = this.$codable.data("cmEditor");
        this.$codable.val(cmEditor.getValue());
        cmEditor.toTextArea();
      }
      const value2 = this.purify(dom.value(this.$codable, this.options.prettifyHtml) || dom.emptyPara);
      const isChange = this.$editable.html() !== value2;
      this.$editable.html(value2);
      this.$editable.height(this.options.height ? this.$codable.height() : "auto");
      this.$editor.removeClass("codeview");
      if (isChange) {
        this.context.triggerEvent("change", this.$editable.html(), this.$editable);
      }
      this.$editable.trigger("focus");
      this.context.invoke("editor.recordChanges");
      this.context.invoke("toolbar.updateCodeview", false);
      this.context.invoke("airPopover.updateCodeview", false);
    }
    destroy() {
      if (this.isActivated()) {
        this.deactivate();
      }
    }
  }
  const EDITABLE_PADDING = 24;
  class Statusbar {
    constructor(context) {
      this.$document = $__default.default(document);
      this.$statusbar = context.layoutInfo.statusbar;
      this.$editable = context.layoutInfo.editable;
      this.$codable = context.layoutInfo.codable;
      this.options = context.options;
    }
    initialize() {
      if (this.options.airMode || this.options.disableResizeEditor) {
        this.destroy();
        return;
      }
      this.$statusbar.on("mousedown touchstart", (event) => {
        event.preventDefault();
        event.stopPropagation();
        const editableTop = this.$editable.offset().top - this.$document.scrollTop();
        const editableCodeTop = this.$codable.offset().top - this.$document.scrollTop();
        const onStatusbarMove = (event2) => {
          let originalEvent = event2.type == "mousemove" ? event2 : event2.originalEvent.touches[0];
          let height = originalEvent.clientY - (editableTop + EDITABLE_PADDING);
          let heightCode = originalEvent.clientY - (editableCodeTop + EDITABLE_PADDING);
          height = this.options.minHeight > 0 ? Math.max(height, this.options.minHeight) : height;
          height = this.options.maxHeight > 0 ? Math.min(height, this.options.maxHeight) : height;
          heightCode = this.options.minHeight > 0 ? Math.max(heightCode, this.options.minHeight) : heightCode;
          heightCode = this.options.maxHeight > 0 ? Math.min(heightCode, this.options.maxHeight) : heightCode;
          this.$editable.height(height);
          this.$codable.height(heightCode);
        };
        this.$document.on("mousemove touchmove", onStatusbarMove).one("mouseup touchend", () => {
          this.$document.off("mousemove touchmove", onStatusbarMove);
        });
      });
    }
    destroy() {
      this.$statusbar.off();
      this.$statusbar.addClass("locked");
    }
  }
  class Fullscreen {
    constructor(context) {
      this.context = context;
      this.$editor = context.layoutInfo.editor;
      this.$toolbar = context.layoutInfo.toolbar;
      this.$editable = context.layoutInfo.editable;
      this.$codable = context.layoutInfo.codable;
      this.$window = $__default.default(window);
      this.$scrollbar = $__default.default("html, body");
      this.scrollbarClassName = "note-fullscreen-body";
      this.onResize = () => {
        this.resizeTo({
          h: this.$window.height() - this.$toolbar.outerHeight()
        });
      };
    }
    resizeTo(size) {
      this.$editable.css("height", size.h);
      this.$codable.css("height", size.h);
      if (this.$codable.data("cmEditor")) {
        this.$codable.data("cmEditor").setSize(null, size.h);
      }
    }
    /**
     * toggle fullscreen
     */
    toggle() {
      this.$editor.toggleClass("fullscreen");
      const isFullscreen = this.isFullscreen();
      this.$scrollbar.toggleClass(this.scrollbarClassName, isFullscreen);
      if (isFullscreen) {
        this.$editable.data("orgHeight", this.$editable[0].style.height || this.$editable.css("height"));
        this.$editable.data("orgMaxHeight", this.$editable[0].style.maxHeight);
        this.$editable.css("maxHeight", "");
        this.$window.on("resize", this.onResize).trigger("resize");
      } else {
        this.$window.off("resize", this.onResize);
        this.resizeTo({ h: this.$editable.data("orgHeight") });
        this.$editable.css("maxHeight", this.$editable.data("orgMaxHeight"));
      }
      this.context.invoke("toolbar.updateFullscreen", isFullscreen);
    }
    isFullscreen() {
      return this.$editor.hasClass("fullscreen");
    }
    destroy() {
      this.$scrollbar.removeClass(this.scrollbarClassName);
    }
  }
  class Handle {
    constructor(context) {
      this.context = context;
      this.$document = $__default.default(document);
      this.$editingArea = context.layoutInfo.editingArea;
      this.options = context.options;
      this.lang = this.options.langInfo;
      this.events = {
        "summernote.mousedown": (we, e) => {
          if (this.update(e.target, e)) {
            e.preventDefault();
          }
        },
        "summernote.keyup summernote.scroll summernote.change summernote.dialog.shown": () => {
          this.update();
        },
        "summernote.disable summernote.blur": () => {
          this.hide();
        },
        "summernote.codeview.toggled": () => {
          this.update();
        }
      };
    }
    initialize() {
      this.$handle = $__default.default([
        '<div class="note-handle">',
        '<div class="note-control-selection">',
        '<div class="note-control-selection-bg"></div>',
        '<div class="note-control-holder note-control-nw"></div>',
        '<div class="note-control-holder note-control-ne"></div>',
        '<div class="note-control-holder note-control-sw"></div>',
        '<div class="',
        this.options.disableResizeImage ? "note-control-holder" : "note-control-sizing",
        ' note-control-se"></div>',
        this.options.disableResizeImage ? "" : '<div class="note-control-selection-info"></div>',
        "</div>",
        "</div>"
      ].join("")).prependTo(this.$editingArea);
      this.$handle.on("mousedown", (event) => {
        if (dom.isControlSizing(event.target)) {
          event.preventDefault();
          event.stopPropagation();
          this.context.invoke("editor.beforeCommand");
          const $target = this.$handle.find(".note-control-selection").data("target");
          const posStart = $target.offset();
          const scrollTop = this.$document.scrollTop();
          const onMouseMove = (event2) => {
            this.context.invoke("editor.resizeTo", {
              x: event2.clientX - posStart.left,
              y: event2.clientY - (posStart.top - scrollTop)
            }, $target, !event2.shiftKey);
            this.update($target[0], event2);
          };
          this.$document.on("mousemove", onMouseMove).one("mouseup", (e) => {
            e.preventDefault();
            this.$document.off("mousemove", onMouseMove);
            this.context.invoke("editor.afterCommand");
          });
          if (!$target.data("ratio")) {
            $target.data("ratio", $target.height() / $target.width());
          }
        }
      });
      this.$handle.on("wheel", (event) => {
        event.preventDefault();
        this.update();
      });
    }
    destroy() {
      this.$handle.remove();
    }
    update(target, event) {
      if (this.context.isDisabled()) {
        return false;
      }
      const isImage = dom.isImg(target);
      const $selection = this.$handle.find(".note-control-selection");
      this.context.invoke("imagePopover.update", target, event);
      if (isImage) {
        const $image = $__default.default(target);
        const areaRect = this.$editingArea[0].getBoundingClientRect();
        const imageRect = target.getBoundingClientRect();
        $selection.css({
          display: "block",
          left: imageRect.left - areaRect.left,
          top: imageRect.top - areaRect.top,
          width: imageRect.width,
          height: imageRect.height
        }).data("target", $image);
        const origImageObj = new Image();
        origImageObj.src = $image.attr("src");
        const sizingText = imageRect.width + "x" + imageRect.height + " (" + this.lang.image.original + ": " + origImageObj.width + "x" + origImageObj.height + ")";
        $selection.find(".note-control-selection-info").text(sizingText);
        this.context.invoke("editor.saveTarget", target);
      } else {
        this.hide();
      }
      return isImage;
    }
    /**
     * hide
     *
     * @param {jQuery} $handle
     */
    hide() {
      this.context.invoke("editor.clearTarget");
      this.$handle.children().hide();
    }
  }
  const defaultScheme = "http://";
  const linkPattern = /^([A-Za-z][A-Za-z0-9+-.]*\:[\/]{2}|tel:|mailto:[A-Z0-9._%+-]+@|xmpp:[A-Z0-9._%+-]+@)?(www\.)?(.+)$/i;
  class AutoLink {
    constructor(context) {
      this.context = context;
      this.options = context.options;
      this.$editable = context.layoutInfo.editable;
      this.events = {
        "summernote.keyup": (we, event) => {
          if (!event.isDefaultPrevented()) {
            this.handleKeyup(event);
          }
        },
        "summernote.keydown": (we, event) => {
          this.handleKeydown(event);
        }
      };
    }
    initialize() {
      this.lastWordRange = null;
    }
    destroy() {
      this.lastWordRange = null;
    }
    replace() {
      const word = this.lastWordRange;
      if (!word) {
        return;
      }
      this.lastWordRange = null;
      const keyword = word.toString();
      const match = keyword.match(linkPattern);
      if (match && (match[1] || match[2])) {
        const link = match[1] ? keyword : defaultScheme + keyword;
        if (isForbiddenLink(link, this.options)) {
          return;
        }
        const urlText = this.options.showDomainOnlyForAutolink ? keyword.replace(/^(?:https?:\/\/)?(?:tel?:?)?(?:mailto?:?)?(?:xmpp?:?)?(?:www\.)?/i, "").split("/")[0] : keyword;
        const node = $__default.default("<a></a>").text(urlText).attr("href", link)[0];
        if (this.context.options.linkTargetBlank) {
          $__default.default(node).attr("target", "_blank");
        }
        this.context.invoke("editor.beforeCommand");
        range.create(
          word.startContainer,
          word.startOffset,
          word.endContainer,
          word.endOffset
        ).replaceWithNode(node);
        this.context.invoke("editor.setLastRange");
        this.context.invoke("editor.afterCommand");
      }
    }
    handleKeydown(event) {
      if (lists.contains([key.code.ENTER, key.code.SPACE], event.keyCode)) {
        this.lastWordRange = this.context.invoke("editor.createRange").getWordRange().nativeRange();
      }
    }
    handleKeyup(event) {
      if (key.code.SPACE === event.keyCode || key.code.ENTER === event.keyCode && !event.shiftKey) {
        this.replace();
      }
    }
  }
  class AutoSync {
    constructor(context) {
      this.$note = context.layoutInfo.note;
      this.events = {
        "summernote.change": () => {
          this.$note.val(context.invoke("code"));
        }
      };
    }
    shouldInitialize() {
      return dom.isTextarea(this.$note[0]);
    }
  }
  class AutoReplace {
    constructor(context) {
      this.context = context;
      this.options = context.options.replace || {};
      this.keys = [key.code.ENTER, key.code.SPACE, key.code.SLASH];
      this.marks = [".", ",", ";"];
      this.terminatorCode = null;
      this.events = {
        "summernote.keyup": (we, event) => {
          if (!event.isDefaultPrevented()) {
            this.handleKeyup(event);
          }
        },
        "summernote.keydown": (we, event) => {
          this.handleKeydown(event);
        }
      };
    }
    shouldInitialize() {
      return !!this.options.match;
    }
    initialize() {
      this.isActive = true;
      this.lastWord = null;
    }
    destroy() {
      this.isActive = false;
      this.lastWord = null;
    }
    replace() {
      const word = this.lastWord;
      if (!word) {
        return;
      }
      this.lastWord = null;
      const keyword = word.toString();
      this.options.match(keyword, (match) => {
        if (match && this.isActive && word.toString() === keyword) {
          let node = "";
          if (typeof match === "string") {
            node = dom.createText(match);
          } else if (match instanceof $__default.default) {
            node = match[0];
          } else if (match instanceof Node) {
            node = match;
          }
          if (!node) return;
          this.context.invoke("editor.beforeCommand");
          range.create(
            word.startContainer,
            word.startOffset,
            word.endContainer,
            word.endOffset
          ).replaceWithNode(node);
          this.context.invoke("editor.setLastRange");
          this.context.invoke("editor.afterCommand");
        }
      });
    }
    isTerminator(event) {
      return lists.contains(this.keys, event.keyCode) || lists.contains(this.marks, event.key);
    }
    handleKeydown(event) {
      const isTerminator = this.isTerminator(event);
      if (isTerminator && !this.terminatorCode) {
        this.lastWord = this.context.invoke("editor.createRange").getWordRange().nativeRange();
      }
      this.terminatorCode = isTerminator ? event.keyCode : null;
    }
    handleKeyup(event) {
      if (event.keyCode === this.terminatorCode) {
        this.terminatorCode = null;
      }
      if (this.isTerminator(event)) {
        this.replace();
      }
    }
  }
  class Placeholder {
    constructor(context) {
      this.context = context;
      this.$editingArea = context.layoutInfo.editingArea;
      this.options = context.options;
      if (this.options.inheritPlaceholder === true) {
        this.options.placeholder = this.context.$note.attr("placeholder") || this.options.placeholder;
      }
      this.events = {
        "summernote.init summernote.change": () => {
          this.update();
        },
        "summernote.codeview.toggled": () => {
          this.update();
        }
      };
    }
    shouldInitialize() {
      return !!this.options.placeholder;
    }
    initialize() {
      this.$placeholder = $__default.default('<div class="note-placeholder"></div>');
      this.$placeholder.on("click", () => {
        this.context.invoke("focus");
      }).html(this.options.placeholder).prependTo(this.$editingArea);
      this.update();
    }
    destroy() {
      this.$placeholder.remove();
    }
    update() {
      const isShow = !this.context.invoke("codeview.isActivated") && this.context.invoke("editor.isEmpty");
      this.$placeholder.toggle(isShow);
    }
  }
  class Buttons {
    constructor(context) {
      this.ui = $__default.default.summernote.ui;
      this.context = context;
      this.$toolbar = context.layoutInfo.toolbar;
      this.options = context.options;
      this.lang = this.options.langInfo;
      this.invertedKeyMap = func.invertObject(
        this.options.keyMap[env.isMac ? "mac" : "pc"]
      );
    }
    representShortcut(editorMethod) {
      let shortcut = this.invertedKeyMap[editorMethod];
      if (!this.options.shortcuts || !shortcut) {
        return "";
      }
      if (env.isMac) {
        shortcut = shortcut.replace("CMD", "\u2318").replace("SHIFT", "\u21E7");
      }
      shortcut = shortcut.replace("BACKSLASH", "\\").replace("SLASH", "/").replace("LEFTBRACKET", "[").replace("RIGHTBRACKET", "]");
      return " (" + shortcut + ")";
    }
    button(o) {
      if (!this.options.tooltip && o.tooltip) {
        const { tooltip, callback } = o;
        o.callback = ($button) => {
          if (!$button.text().trim()) {
            $button.attr("aria-label", tooltip);
          }
          callback == null ? void 0 : callback($button);
        };
        delete o.tooltip;
      }
      o.container = this.options.container;
      return this.ui.button(o);
    }
    initialize() {
      this.addToolbarButtons();
      this.addImagePopoverButtons();
      this.addLinkPopoverButtons();
      this.addTablePopoverButtons();
      this.fontInstalledMap = {};
    }
    destroy() {
      delete this.fontInstalledMap;
    }
    isFontInstalled(name) {
      if (!Object.prototype.hasOwnProperty.call(this.fontInstalledMap, name)) {
        this.fontInstalledMap[name] = env.isFontInstalled(name) || lists.contains(this.options.fontNamesIgnoreCheck, name);
      }
      return this.fontInstalledMap[name];
    }
    isFontDeservedToAdd(name) {
      name = name.toLowerCase();
      return name !== "" && this.isFontInstalled(name) && env.genericFontFamilies.indexOf(name) === -1;
    }
    colorPalette(className, tooltip, backColor, foreColor) {
      return this.ui.buttonGroup({
        className: "note-color " + className,
        children: [
          this.button({
            className: "note-current-color-button",
            contents: this.ui.icon(this.options.icons.font + " note-recent-color"),
            tooltip,
            click: (event) => {
              const $button = $__default.default(event.currentTarget);
              if (backColor && foreColor) {
                this.context.invoke("editor.color", {
                  backColor: $button.attr("data-backColor"),
                  foreColor: $button.attr("data-foreColor")
                });
              } else if (backColor) {
                this.context.invoke("editor.color", {
                  backColor: $button.attr("data-backColor")
                });
              } else if (foreColor) {
                this.context.invoke("editor.color", {
                  foreColor: $button.attr("data-foreColor")
                });
              }
            },
            callback: ($button) => {
              const $recentColor = $button.find(".note-recent-color");
              if (backColor) {
                $recentColor.css("background-color", this.options.colorButton.backColor);
                $button.attr("data-backColor", this.options.colorButton.backColor);
              }
              if (foreColor) {
                $recentColor.css("color", this.options.colorButton.foreColor);
                $button.attr("data-foreColor", this.options.colorButton.foreColor);
              } else {
                $recentColor.css("color", "transparent");
              }
            }
          }),
          this.button({
            className: "dropdown-toggle",
            contents: this.ui.dropdownButtonContents("", this.options),
            tooltip: this.lang.color.more,
            data: {
              toggle: "dropdown"
            }
          }),
          this.ui.dropdown({
            items: (backColor ? [
              '<div class="note-palette">',
              '<div class="note-palette-title">' + this.lang.color.background + "</div>",
              "<div>",
              '<button type="button" class="note-color-reset btn btn-light btn-default" data-event="backColor" data-value="transparent">',
              this.lang.color.transparent,
              "</button>",
              "</div>",
              '<div class="note-holder" data-event="backColor"><!-- back colors --></div>',
              "<div>",
              '<button type="button" class="note-color-select btn btn-light btn-default" data-event="openPalette" data-value="backColorPicker-' + this.options.id + '">',
              this.lang.color.cpSelect,
              "</button>",
              '<input type="color" id="backColorPicker-' + this.options.id + '" class="note-btn note-color-select-btn" value="' + this.options.colorButton.backColor + '" data-event="backColorPalette-' + this.options.id + '">',
              "</div>",
              '<div class="note-holder-custom" id="backColorPalette-' + this.options.id + '" data-event="backColor"></div>',
              "</div>"
            ].join("") : "") + (foreColor ? [
              '<div class="note-palette">',
              '<div class="note-palette-title">' + this.lang.color.foreground + "</div>",
              "<div>",
              '<button type="button" class="note-color-reset btn btn-light btn-default" data-event="removeFormat" data-value="foreColor">',
              this.lang.color.resetToDefault,
              "</button>",
              "</div>",
              '<div class="note-holder" data-event="foreColor"><!-- fore colors --></div>',
              "<div>",
              '<button type="button" class="note-color-select btn btn-light btn-default" data-event="openPalette" data-value="foreColorPicker-' + this.options.id + '">',
              this.lang.color.cpSelect,
              "</button>",
              '<input type="color" id="foreColorPicker-' + this.options.id + '" class="note-btn note-color-select-btn" value="' + this.options.colorButton.foreColor + '" data-event="foreColorPalette-' + this.options.id + '">',
              "</div>",
              // Fix missing Div, Commented to find easily if it's wrong
              '<div class="note-holder-custom" id="foreColorPalette-' + this.options.id + '" data-event="foreColor"></div>',
              "</div>"
            ].join("") : ""),
            callback: ($dropdown) => {
              $dropdown.find(".note-holder").each((idx, item) => {
                const $holder = $__default.default(item);
                $holder.append(this.ui.palette({
                  colors: this.options.colors,
                  colorsName: this.options.colorsName,
                  eventName: $holder.data("event"),
                  container: this.options.container,
                  tooltip: this.options.tooltip
                }).render());
              });
              var customColors = [
                ["#FFFFFF", "#FFFFFF", "#FFFFFF", "#FFFFFF", "#FFFFFF", "#FFFFFF", "#FFFFFF", "#FFFFFF"]
              ];
              $dropdown.find(".note-holder-custom").each((idx, item) => {
                const $holder = $__default.default(item);
                $holder.append(this.ui.palette({
                  colors: customColors,
                  colorsName: customColors,
                  eventName: $holder.data("event"),
                  container: this.options.container,
                  tooltip: this.options.tooltip
                }).render());
              });
              $dropdown.find("input[type=color]").each((idx, item) => {
                $__default.default(item).attr("aria-label", this.lang.color[item.id.startsWith("backColor") ? "background" : "foreground"]);
                $__default.default(item).on("change", function() {
                  const $chip = $dropdown.find("#" + $__default.default(this).data("event")).find(".note-color-btn").first();
                  const color = this.value.toUpperCase();
                  $chip.css("background-color", color).attr("aria-label", color).attr("data-value", color).attr("data-original-title", color);
                  $chip.trigger("click");
                });
              });
            },
            click: (event) => {
              event.stopPropagation();
              const $parent = $__default.default("." + className).find(".note-dropdown-menu");
              const $button = $__default.default(event.target);
              const eventName = $button.data("event");
              const value2 = $button.attr("data-value");
              if (eventName === "openPalette") {
                const $picker = $parent.find("#" + value2);
                const $palette = $__default.default($parent.find("#" + $picker.data("event")).find(".note-color-row")[0]);
                const $chip = $palette.find(".note-color-btn").last().detach();
                const color = $picker.val();
                $chip.css("background-color", color).attr("aria-label", color).attr("data-value", color).attr("data-original-title", color);
                $palette.prepend($chip);
                $picker.trigger("click");
              } else {
                if (lists.contains(["backColor", "foreColor"], eventName)) {
                  const key2 = eventName === "backColor" ? "background-color" : "color";
                  const $color = $button.closest(".note-color").find(".note-recent-color");
                  const $currentButton = $button.closest(".note-color").find(".note-current-color-button");
                  $color.css(key2, value2);
                  $currentButton.attr("data-" + eventName, value2);
                }
                this.context.invoke("editor." + eventName, value2);
              }
            }
          })
        ]
      }).render();
    }
    addToolbarButtons() {
      this.context.memo("button.style", () => {
        return this.ui.buttonGroup([
          this.button({
            className: "dropdown-toggle",
            contents: this.ui.dropdownButtonContents(
              this.ui.icon(this.options.icons.magic),
              this.options
            ),
            tooltip: this.lang.style.style,
            data: {
              toggle: "dropdown"
            }
          }),
          this.ui.dropdown({
            className: "dropdown-style",
            items: this.options.styleTags,
            title: this.lang.style.style,
            template: (item) => {
              if (typeof item === "string") {
                item = {
                  tag: item,
                  title: Object.prototype.hasOwnProperty.call(this.lang.style, item) ? this.lang.style[item] : item
                };
              }
              const tag = item.tag;
              const title = item.title;
              const style = item.style ? ' style="' + item.style + '" ' : "";
              const className = item.className ? ' class="' + item.className + '"' : "";
              return "<" + tag + style + className + ">" + title + "</" + tag + ">";
            },
            click: this.context.createInvokeHandler("editor.formatBlock")
          })
        ]).render();
      });
      for (let styleIdx = 0, styleLen = this.options.styleTags.length; styleIdx < styleLen; styleIdx++) {
        const item = this.options.styleTags[styleIdx];
        const isPlain = typeof item === "string";
        const tag = isPlain ? item : item.tag;
        if (!isPlain && this.context.memo("button.style." + tag)) {
          continue;
        }
        this.context.memo("button.style." + tag, () => {
          return this.button({
            className: "note-btn-style-" + tag,
            contents: '<div data-value="' + tag + '">' + tag.toUpperCase() + "</div>",
            tooltip: isPlain ? this.lang.style[item] : item.title,
            click: isPlain ? this.context.createInvokeHandler("editor.formatBlock") : (event) => {
              event.preventDefault();
              const $target = $__default.default(document.createElement(tag)).addClass(item.className || "");
              this.context.invoke("editor.formatBlock", item.value || tag, $target);
            }
          }).render();
        });
      }
      this.context.memo("button.bold", () => {
        return this.button({
          className: "note-btn-bold",
          contents: this.ui.icon(this.options.icons.bold),
          tooltip: this.lang.font.bold + this.representShortcut("bold"),
          click: this.context.createInvokeHandlerAndUpdateState("editor.bold")
        }).render();
      });
      this.context.memo("button.italic", () => {
        return this.button({
          className: "note-btn-italic",
          contents: this.ui.icon(this.options.icons.italic),
          tooltip: this.lang.font.italic + this.representShortcut("italic"),
          click: this.context.createInvokeHandlerAndUpdateState("editor.italic")
        }).render();
      });
      this.context.memo("button.underline", () => {
        return this.button({
          className: "note-btn-underline",
          contents: this.ui.icon(this.options.icons.underline),
          tooltip: this.lang.font.underline + this.representShortcut("underline"),
          click: this.context.createInvokeHandlerAndUpdateState("editor.underline")
        }).render();
      });
      this.context.memo("button.clear", () => {
        return this.button({
          contents: this.ui.icon(this.options.icons.eraser),
          tooltip: this.lang.font.clear + this.representShortcut("removeFormat"),
          click: this.context.createInvokeHandler("editor.removeFormat")
        }).render();
      });
      this.context.memo("button.strikethrough", () => {
        return this.button({
          className: "note-btn-strikethrough",
          contents: this.ui.icon(this.options.icons.strikethrough),
          tooltip: this.lang.font.strikethrough + this.representShortcut("strikethrough"),
          click: this.context.createInvokeHandlerAndUpdateState("editor.strikethrough")
        }).render();
      });
      this.context.memo("button.superscript", () => {
        return this.button({
          className: "note-btn-superscript",
          contents: this.ui.icon(this.options.icons.superscript),
          tooltip: this.lang.font.superscript,
          click: this.context.createInvokeHandlerAndUpdateState("editor.superscript")
        }).render();
      });
      this.context.memo("button.subscript", () => {
        return this.button({
          className: "note-btn-subscript",
          contents: this.ui.icon(this.options.icons.subscript),
          tooltip: this.lang.font.subscript,
          click: this.context.createInvokeHandlerAndUpdateState("editor.subscript")
        }).render();
      });
      this.context.memo("button.fontname", () => {
        const styleInfo = this.context.invoke("editor.currentStyle");
        if (this.options.addDefaultFonts) {
          $__default.default.each(styleInfo["font-family"].split(","), (idx, fontname) => {
            fontname = fontname.trim().replace(/['"]+/g, "");
            if (this.isFontDeservedToAdd(fontname)) {
              if (this.options.fontNames.indexOf(fontname) === -1) {
                this.options.fontNames.push(fontname);
              }
            }
          });
        }
        return this.ui.buttonGroup([
          this.button({
            className: "dropdown-toggle",
            contents: this.ui.dropdownButtonContents(
              '<span class="note-current-fontname"></span>',
              this.options
            ),
            tooltip: this.lang.font.name,
            data: {
              toggle: "dropdown"
            }
          }),
          this.ui.dropdownCheck({
            className: "dropdown-fontname",
            checkClassName: this.options.icons.menuCheck,
            items: this.options.fontNames.filter(this.isFontInstalled.bind(this)),
            title: this.lang.font.name,
            template: (item) => {
              return '<span style="font-family: ' + env.validFontName(item) + '">' + item + "</span>";
            },
            click: this.context.createInvokeHandlerAndUpdateState("editor.fontName")
          })
        ]).render();
      });
      this.context.memo("button.fontsize", () => {
        return this.ui.buttonGroup([
          this.button({
            className: "dropdown-toggle",
            contents: this.ui.dropdownButtonContents('<span class="note-current-fontsize"></span>', this.options),
            tooltip: this.lang.font.size,
            data: {
              toggle: "dropdown"
            }
          }),
          this.ui.dropdownCheck({
            className: "dropdown-fontsize",
            checkClassName: this.options.icons.menuCheck,
            items: this.options.fontSizes,
            title: this.lang.font.size,
            click: this.context.createInvokeHandlerAndUpdateState("editor.fontSize")
          })
        ]).render();
      });
      this.context.memo("button.fontsizeunit", () => {
        return this.ui.buttonGroup([
          this.button({
            className: "dropdown-toggle",
            contents: this.ui.dropdownButtonContents('<span class="note-current-fontsizeunit"></span>', this.options),
            tooltip: this.lang.font.sizeunit,
            data: {
              toggle: "dropdown"
            }
          }),
          this.ui.dropdownCheck({
            className: "dropdown-fontsizeunit",
            checkClassName: this.options.icons.menuCheck,
            items: this.options.fontSizeUnits,
            title: this.lang.font.sizeunit,
            click: this.context.createInvokeHandlerAndUpdateState("editor.fontSizeUnit")
          })
        ]).render();
      });
      this.context.memo("button.color", () => {
        return this.colorPalette("note-color-all", this.lang.color.recent, true, true);
      });
      this.context.memo("button.forecolor", () => {
        return this.colorPalette("note-color-fore", this.lang.color.foreground, false, true);
      });
      this.context.memo("button.backcolor", () => {
        return this.colorPalette("note-color-back", this.lang.color.background, true, false);
      });
      this.context.memo("button.ul", () => {
        return this.button({
          contents: this.ui.icon(this.options.icons.unorderedlist),
          tooltip: this.lang.lists.unordered + this.representShortcut("insertUnorderedList"),
          click: this.context.createInvokeHandler("editor.insertUnorderedList")
        }).render();
      });
      this.context.memo("button.ol", () => {
        return this.button({
          contents: this.ui.icon(this.options.icons.orderedlist),
          tooltip: this.lang.lists.ordered + this.representShortcut("insertOrderedList"),
          click: this.context.createInvokeHandler("editor.insertOrderedList")
        }).render();
      });
      const justifyLeft = this.button({
        contents: this.ui.icon(this.options.icons.alignLeft),
        tooltip: this.lang.paragraph.left + this.representShortcut("justifyLeft"),
        click: this.context.createInvokeHandler("editor.justifyLeft")
      });
      const justifyCenter = this.button({
        contents: this.ui.icon(this.options.icons.alignCenter),
        tooltip: this.lang.paragraph.center + this.representShortcut("justifyCenter"),
        click: this.context.createInvokeHandler("editor.justifyCenter")
      });
      const justifyRight = this.button({
        contents: this.ui.icon(this.options.icons.alignRight),
        tooltip: this.lang.paragraph.right + this.representShortcut("justifyRight"),
        click: this.context.createInvokeHandler("editor.justifyRight")
      });
      const justifyFull = this.button({
        contents: this.ui.icon(this.options.icons.alignJustify),
        tooltip: this.lang.paragraph.justify + this.representShortcut("justifyFull"),
        click: this.context.createInvokeHandler("editor.justifyFull")
      });
      const outdent = this.button({
        contents: this.ui.icon(this.options.icons.outdent),
        tooltip: this.lang.paragraph.outdent + this.representShortcut("outdent"),
        click: this.context.createInvokeHandler("editor.outdent")
      });
      const indent = this.button({
        contents: this.ui.icon(this.options.icons.indent),
        tooltip: this.lang.paragraph.indent + this.representShortcut("indent"),
        click: this.context.createInvokeHandler("editor.indent")
      });
      this.context.memo("button.justifyLeft", () => justifyLeft.render());
      this.context.memo("button.justifyCenter", () => justifyCenter.render());
      this.context.memo("button.justifyRight", () => justifyRight.render());
      this.context.memo("button.justifyFull", () => justifyFull.render());
      this.context.memo("button.outdent", () => outdent.render());
      this.context.memo("button.indent", () => indent.render());
      this.context.memo("button.paragraph", () => {
        return this.ui.buttonGroup([
          this.button({
            className: "dropdown-toggle",
            contents: this.ui.dropdownButtonContents(this.ui.icon(this.options.icons.alignLeft), this.options),
            tooltip: this.lang.paragraph.paragraph,
            data: {
              toggle: "dropdown"
            }
          }),
          this.ui.dropdown([
            this.ui.buttonGroup({
              className: "note-align",
              children: [justifyLeft, justifyCenter, justifyRight, justifyFull]
            }),
            this.ui.buttonGroup({
              className: "note-list",
              children: [outdent, indent]
            })
          ])
        ]).render();
      });
      this.context.memo("button.height", () => {
        return this.ui.buttonGroup([
          this.button({
            className: "dropdown-toggle",
            contents: this.ui.dropdownButtonContents(this.ui.icon(this.options.icons.textHeight), this.options),
            tooltip: this.lang.font.height,
            data: {
              toggle: "dropdown"
            }
          }),
          this.ui.dropdownCheck({
            items: this.options.lineHeights,
            checkClassName: this.options.icons.menuCheck,
            className: "dropdown-line-height",
            title: this.lang.font.height,
            click: this.context.createInvokeHandler("editor.lineHeight")
          })
        ]).render();
      });
      this.context.memo("button.table", () => {
        return this.ui.buttonGroup([
          this.button({
            className: "dropdown-toggle",
            contents: this.ui.dropdownButtonContents(this.ui.icon(this.options.icons.table), this.options),
            tooltip: this.lang.table.table,
            data: {
              toggle: "dropdown"
            }
          }),
          this.ui.dropdown({
            title: this.lang.table.table,
            className: "note-table",
            items: [
              '<div class="note-dimension-picker">',
              '<div class="note-dimension-picker-mousecatcher" data-event="insertTable" data-value="1x1"></div>',
              '<div class="note-dimension-picker-highlighted"></div>',
              '<div class="note-dimension-picker-unhighlighted"></div>',
              "</div>",
              '<div class="note-dimension-display">1 x 1</div>'
            ].join("")
          })
        ], {
          callback: ($node) => {
            const $catcher = $node.find(".note-dimension-picker-mousecatcher");
            $catcher.css({
              width: this.options.insertTableMaxSize.col + "em",
              height: this.options.insertTableMaxSize.row + "em"
            }).on("mousedown", (event) => event.preventDefault()).on("mouseup", this.context.createInvokeHandler("editor.insertTable")).on("mousemove", this.tableMoveHandler.bind(this));
          }
        }).render();
      });
      this.context.memo("button.link", () => {
        return this.button({
          contents: this.ui.icon(this.options.icons.link),
          tooltip: this.lang.link.link + this.representShortcut("linkDialog.show"),
          click: this.context.createInvokeHandler("linkDialog.show")
        }).render();
      });
      this.context.memo("button.picture", () => {
        return this.button({
          contents: this.ui.icon(this.options.icons.picture),
          tooltip: this.lang.image.image,
          click: this.context.createInvokeHandler("imageDialog.show")
        }).render();
      });
      this.context.memo("button.video", () => {
        return this.button({
          contents: this.ui.icon(this.options.icons.video),
          tooltip: this.lang.video.video,
          click: this.context.createInvokeHandler("videoDialog.show")
        }).render();
      });
      this.context.memo("button.hr", () => {
        return this.button({
          contents: this.ui.icon(this.options.icons.minus),
          tooltip: this.lang.hr.insert + this.representShortcut("insertHorizontalRule"),
          click: this.context.createInvokeHandler("editor.insertHorizontalRule")
        }).render();
      });
      this.context.memo("button.fullscreen", () => {
        return this.button({
          className: "btn-fullscreen note-codeview-keep",
          contents: this.ui.icon(this.options.icons.arrowsAlt),
          tooltip: this.lang.options.fullscreen,
          click: this.context.createInvokeHandler("fullscreen.toggle")
        }).render();
      });
      this.context.memo("button.codeview", () => {
        return this.button({
          className: "btn-codeview note-codeview-keep",
          contents: this.ui.icon(this.options.icons.code),
          tooltip: this.lang.options.codeview,
          click: this.context.createInvokeHandler("codeview.toggle")
        }).render();
      });
      this.context.memo("button.redo", () => {
        return this.button({
          contents: this.ui.icon(this.options.icons.redo),
          tooltip: this.lang.history.redo + this.representShortcut("redo"),
          click: this.context.createInvokeHandler("editor.redo")
        }).render();
      });
      this.context.memo("button.undo", () => {
        return this.button({
          contents: this.ui.icon(this.options.icons.undo),
          tooltip: this.lang.history.undo + this.representShortcut("undo"),
          click: this.context.createInvokeHandler("editor.undo")
        }).render();
      });
      this.context.memo("button.help", () => {
        return this.button({
          contents: this.ui.icon(this.options.icons.question),
          tooltip: this.lang.options.help,
          click: this.context.createInvokeHandler("helpDialog.show")
        }).render();
      });
    }
    /**
     * image: [
     *   ['imageResize', ['resizeFull', 'resizeHalf', 'resizeQuarter', 'resizeNone']],
     *   ['float', ['floatLeft', 'floatRight', 'floatNone']],
     *   ['remove', ['removeMedia']],
     * ],
     */
    addImagePopoverButtons() {
      this.context.memo("button.resizeFull", () => {
        return this.button({
          contents: '<span class="note-fontsize-10">100%</span>',
          tooltip: this.lang.image.resizeFull,
          click: this.context.createInvokeHandler("editor.resize", "1")
        }).render();
      });
      this.context.memo("button.resizeHalf", () => {
        return this.button({
          contents: '<span class="note-fontsize-10">50%</span>',
          tooltip: this.lang.image.resizeHalf,
          click: this.context.createInvokeHandler("editor.resize", "0.5")
        }).render();
      });
      this.context.memo("button.resizeQuarter", () => {
        return this.button({
          contents: '<span class="note-fontsize-10">25%</span>',
          tooltip: this.lang.image.resizeQuarter,
          click: this.context.createInvokeHandler("editor.resize", "0.25")
        }).render();
      });
      this.context.memo("button.resizeNone", () => {
        return this.button({
          contents: this.ui.icon(this.options.icons.rollback),
          tooltip: this.lang.image.resizeNone,
          click: this.context.createInvokeHandler("editor.resize", "0")
        }).render();
      });
      this.context.memo("button.floatLeft", () => {
        return this.button({
          contents: this.ui.icon(this.options.icons.floatLeft),
          tooltip: this.lang.image.floatLeft,
          click: this.context.createInvokeHandler("editor.floatMe", "left")
        }).render();
      });
      this.context.memo("button.floatRight", () => {
        return this.button({
          contents: this.ui.icon(this.options.icons.floatRight),
          tooltip: this.lang.image.floatRight,
          click: this.context.createInvokeHandler("editor.floatMe", "right")
        }).render();
      });
      this.context.memo("button.floatNone", () => {
        return this.button({
          contents: this.ui.icon(this.options.icons.rollback),
          tooltip: this.lang.image.floatNone,
          click: this.context.createInvokeHandler("editor.floatMe", "none")
        }).render();
      });
      this.context.memo("button.removeMedia", () => {
        return this.button({
          contents: this.ui.icon(this.options.icons.trash),
          tooltip: this.lang.image.remove,
          click: this.context.createInvokeHandler("editor.removeMedia")
        }).render();
      });
    }
    addLinkPopoverButtons() {
      this.context.memo("button.linkDialogShow", () => {
        return this.button({
          contents: this.ui.icon(this.options.icons.link),
          tooltip: this.lang.link.edit,
          click: this.context.createInvokeHandler("linkDialog.show")
        }).render();
      });
      this.context.memo("button.unlink", () => {
        return this.button({
          contents: this.ui.icon(this.options.icons.unlink),
          tooltip: this.lang.link.unlink,
          click: this.context.createInvokeHandler("editor.unlink")
        }).render();
      });
    }
    /**
     * table : [
     *  ['add', ['addRowDown', 'addRowUp', 'addColLeft', 'addColRight']],
     *  ['merge', ['mergeCells', 'splitCell']],
     *  ['delete', ['deleteRow', 'deleteCol', 'deleteTable']]
     * ],
     */
    addTablePopoverButtons() {
      this.context.memo("button.addRowUp", () => {
        return this.button({
          className: "btn-md",
          contents: this.ui.icon(this.options.icons.rowAbove),
          tooltip: this.lang.table.addRowAbove,
          click: this.context.createInvokeHandler("editor.addRow", "top")
        }).render();
      });
      this.context.memo("button.addRowDown", () => {
        return this.button({
          className: "btn-md",
          contents: this.ui.icon(this.options.icons.rowBelow),
          tooltip: this.lang.table.addRowBelow,
          click: this.context.createInvokeHandler("editor.addRow", "bottom")
        }).render();
      });
      this.context.memo("button.addColLeft", () => {
        return this.button({
          className: "btn-md",
          contents: this.ui.icon(this.options.icons.colBefore),
          tooltip: this.lang.table.addColLeft,
          click: this.context.createInvokeHandler("editor.addCol", "left")
        }).render();
      });
      this.context.memo("button.addColRight", () => {
        return this.button({
          className: "btn-md",
          contents: this.ui.icon(this.options.icons.colAfter),
          tooltip: this.lang.table.addColRight,
          click: this.context.createInvokeHandler("editor.addCol", "right")
        }).render();
      });
      this.context.memo("button.mergeCells", () => {
        return this.button({
          className: "btn-md note-btn-merge-cells",
          contents: this.ui.icon(this.options.icons.mergeCells),
          tooltip: this.lang.table.mergeCells,
          click: this.context.createInvokeHandler("editor.mergeCells")
        }).render();
      });
      this.context.memo("button.splitCell", () => {
        return this.button({
          className: "btn-md note-btn-split-cell",
          contents: this.ui.icon(this.options.icons.splitCell),
          tooltip: this.lang.table.splitCell,
          click: this.context.createInvokeHandler("editor.splitCell")
        }).render();
      });
      this.context.memo("button.deleteRow", () => {
        return this.button({
          className: "btn-md",
          contents: this.ui.icon(this.options.icons.rowRemove),
          tooltip: this.lang.table.delRow,
          click: this.context.createInvokeHandler("editor.deleteRow")
        }).render();
      });
      this.context.memo("button.deleteCol", () => {
        return this.button({
          className: "btn-md",
          contents: this.ui.icon(this.options.icons.colRemove),
          tooltip: this.lang.table.delCol,
          click: this.context.createInvokeHandler("editor.deleteCol")
        }).render();
      });
      this.context.memo("button.deleteTable", () => {
        return this.button({
          className: "btn-md",
          contents: this.ui.icon(this.options.icons.trash),
          tooltip: this.lang.table.delTable,
          click: this.context.createInvokeHandler("editor.deleteTable")
        }).render();
      });
    }
    build($container, groups) {
      for (let groupIdx = 0, groupLen = groups.length; groupIdx < groupLen; groupIdx++) {
        const group = groups[groupIdx];
        const groupName = Array.isArray(group) ? group[0] : group;
        const buttons = Array.isArray(group) ? group.length === 1 ? [group[0]] : group[1] : [group];
        const $group = this.ui.buttonGroup({
          className: "note-" + groupName
        }).render();
        for (let idx = 0, len = buttons.length; idx < len; idx++) {
          const btn = this.context.memo("button." + buttons[idx]);
          if (btn) {
            $group.append(typeof btn === "function" ? btn(this.context) : btn);
          }
        }
        $group.appendTo($container);
      }
    }
    /** Shows the current value on its button, and says it if no tooltip names the button. */
    showCurrent($value, name, value2 = "") {
      $value.text(value2);
      if (!this.options.tooltip) {
        $value.closest("button").attr("aria-label", `${name} ${value2}`.trim());
      }
    }
    /**
     * @param {jQuery} [$container]
     */
    updateCurrentStyle($container) {
      const $cont = $container || this.$toolbar;
      const styleInfo = this.context.invoke("editor.currentStyle");
      this.updateBtnStates($cont, {
        ".note-btn-bold": () => {
          return styleInfo["font-bold"] === "bold";
        },
        ".note-btn-italic": () => {
          return styleInfo["font-italic"] === "italic";
        },
        ".note-btn-underline": () => {
          return styleInfo["font-underline"] === "underline";
        },
        ".note-btn-subscript": () => {
          return styleInfo["font-subscript"] === "subscript";
        },
        ".note-btn-superscript": () => {
          return styleInfo["font-superscript"] === "superscript";
        },
        ".note-btn-strikethrough": () => {
          return styleInfo["font-strikethrough"] === "strikethrough";
        }
      });
      if (styleInfo["font-family"]) {
        const fontNames = styleInfo["font-family"].split(",").map((name) => {
          return name.replace(/[\'\"]/g, "").replace(/\s+$/, "").replace(/^\s+/, "");
        });
        const fontName = lists.find(fontNames, this.isFontInstalled.bind(this));
        $cont.find(".dropdown-fontname a").each((idx, item) => {
          const $item = $__default.default(item);
          const isChecked = $item.data("value") + "" === fontName + "";
          $item.toggleClass("checked", isChecked);
        });
        const $fontName = $cont.find(".note-current-fontname").css("font-family", fontName || "");
        this.showCurrent($fontName, this.lang.font.name, fontName || "");
      }
      if (styleInfo["font-size"]) {
        const fontSize = styleInfo["font-size"];
        $cont.find(".dropdown-fontsize a").each((idx, item) => {
          const $item = $__default.default(item);
          const isChecked = Number($item.data("value")) === fontSize;
          $item.toggleClass("checked", isChecked);
        });
        this.showCurrent($cont.find(".note-current-fontsize"), this.lang.font.size, fontSize);
        const fontSizeUnit = styleInfo["font-size-unit"];
        $cont.find(".dropdown-fontsizeunit a").each((idx, item) => {
          const $item = $__default.default(item);
          const isChecked = $item.data("value") + "" === fontSizeUnit + "";
          $item.toggleClass("checked", isChecked);
        });
        this.showCurrent($cont.find(".note-current-fontsizeunit"), this.lang.font.sizeunit, fontSizeUnit == null ? void 0 : fontSizeUnit[0]);
      }
      if (styleInfo["line-height"]) {
        const lineHeight = styleInfo["line-height"];
        $cont.find(".dropdown-line-height a").each((idx, item) => {
          const $item = $__default.default(item);
          const isChecked = $__default.default(item).data("value") + "" === lineHeight + "";
          $item.toggleClass("checked", isChecked);
        });
        $cont.find(".note-current-line-height").text(lineHeight);
      }
    }
    updateBtnStates($container, infos) {
      $__default.default.each(infos, (selector, pred) => {
        this.ui.toggleBtnActive($container.find(selector), pred());
      });
    }
    tableMoveHandler(event) {
      const PX_PER_EM = 18;
      const $picker = $__default.default(event.target.parentNode);
      const $dimensionDisplay = $picker.next();
      const $catcher = $picker.find(".note-dimension-picker-mousecatcher");
      const $highlighted = $picker.find(".note-dimension-picker-highlighted");
      const $unhighlighted = $picker.find(".note-dimension-picker-unhighlighted");
      let posOffset;
      if (event.offsetX === void 0) {
        const posCatcher = $__default.default(event.target).offset();
        posOffset = {
          x: event.pageX - posCatcher.left,
          y: event.pageY - posCatcher.top
        };
      } else {
        posOffset = {
          x: event.offsetX,
          y: event.offsetY
        };
      }
      const dim = {
        c: Math.ceil(posOffset.x / PX_PER_EM) || 1,
        r: Math.ceil(posOffset.y / PX_PER_EM) || 1
      };
      $highlighted.css({ width: dim.c + "em", height: dim.r + "em" });
      $catcher.data("value", dim.c + "x" + dim.r);
      if (dim.c > 3 && dim.c < this.options.insertTableMaxSize.col) {
        $unhighlighted.css({ width: dim.c + 1 + "em" });
      }
      if (dim.r > 3 && dim.r < this.options.insertTableMaxSize.row) {
        $unhighlighted.css({ height: dim.r + 1 + "em" });
      }
      $dimensionDisplay.html(dim.c + " x " + dim.r);
    }
  }
  class Toolbar {
    constructor(context) {
      this.context = context;
      this.$window = $__default.default(window);
      this.$document = $__default.default(document);
      this.ui = $__default.default.summernote.ui;
      this.$note = context.layoutInfo.note;
      this.$editor = context.layoutInfo.editor;
      this.$toolbar = context.layoutInfo.toolbar;
      this.$editable = context.layoutInfo.editable;
      this.$statusbar = context.layoutInfo.statusbar;
      this.options = context.options;
      this.isFollowing = false;
      this.followScroll = this.followScroll.bind(this);
    }
    shouldInitialize() {
      return !this.options.airMode;
    }
    initialize() {
      this.options.toolbar = this.options.toolbar || [];
      if (!this.options.toolbar.length) {
        this.$toolbar.hide();
      } else {
        this.context.invoke("buttons.build", this.$toolbar, this.options.toolbar);
      }
      if (this.options.toolbarContainer) {
        this.$toolbar.appendTo(this.options.toolbarContainer);
      }
      this.changeContainer(false);
      this.$note.on("summernote.keyup summernote.mouseup summernote.change", () => {
        this.context.invoke("buttons.updateCurrentStyle");
      });
      this.context.invoke("buttons.updateCurrentStyle");
      if (this.options.followingToolbar) {
        this.$window.on("scroll resize", this.followScroll);
      }
    }
    destroy() {
      this.$toolbar.children().remove();
      if (this.options.followingToolbar) {
        this.$window.off("scroll resize", this.followScroll);
      }
    }
    followScroll() {
      if (this.$editor.hasClass("fullscreen")) {
        return false;
      }
      const editorHeight = this.$editor.outerHeight();
      const editorWidth = this.$editor.width();
      const toolbarHeight = this.$toolbar.height();
      const statusbarHeight = this.$statusbar.height();
      let otherBarHeight = 0;
      if (this.options.otherStaticBar) {
        otherBarHeight = $__default.default(this.options.otherStaticBar).outerHeight() || 0;
      }
      const currentOffset = this.$document.scrollTop();
      const editorOffsetTop = this.$editor.offset().top;
      const editorOffsetBottom = editorOffsetTop + editorHeight;
      const activateOffset = editorOffsetTop - otherBarHeight;
      const deactivateOffsetBottom = editorOffsetBottom - otherBarHeight - toolbarHeight - statusbarHeight;
      if (!this.isFollowing && currentOffset > activateOffset && currentOffset < deactivateOffsetBottom - toolbarHeight) {
        this.isFollowing = true;
        this.$editable.css({
          marginTop: this.$toolbar.outerHeight()
        });
        this.$toolbar.css({
          position: "fixed",
          top: otherBarHeight,
          width: editorWidth,
          zIndex: 1e3
        });
      } else if (this.isFollowing && (currentOffset < activateOffset || currentOffset > deactivateOffsetBottom)) {
        this.isFollowing = false;
        this.$toolbar.css({
          position: "relative",
          top: 0,
          width: "100%",
          zIndex: "auto"
        });
        this.$editable.css({
          marginTop: ""
        });
      }
    }
    changeContainer(isFullscreen) {
      if (isFullscreen) {
        this.$toolbar.prependTo(this.$editor);
      } else {
        if (this.options.toolbarContainer) {
          this.$toolbar.appendTo(this.options.toolbarContainer);
        }
      }
      if (this.options.followingToolbar) {
        this.followScroll();
      }
    }
    updateFullscreen(isFullscreen) {
      this.ui.toggleBtnActive(this.$toolbar.find(".btn-fullscreen"), isFullscreen);
      this.changeContainer(isFullscreen);
    }
    updateCodeview(isCodeview) {
      this.ui.toggleBtnActive(this.$toolbar.find(".btn-codeview"), isCodeview);
      if (isCodeview) {
        this.deactivate();
      } else {
        this.activate();
      }
    }
    activate(isIncludeCodeview) {
      let $btn = this.$toolbar.find("button");
      if (!isIncludeCodeview) {
        $btn = $btn.not(".note-codeview-keep");
      }
      this.ui.toggleBtn($btn, true);
    }
    deactivate(isIncludeCodeview) {
      let $btn = this.$toolbar.find("button");
      if (!isIncludeCodeview) {
        $btn = $btn.not(".note-codeview-keep");
      }
      this.ui.toggleBtn($btn, false);
    }
  }
  const MAILTO_PATTERN = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
  const TEL_PATTERN = /^(\+?\d{1,3}[\s-]?)?(\d{1,4})[\s-]?(\d{1,4})[\s-]?(\d{1,4})$/;
  const URL_SCHEME_PATTERN = /^([A-Za-z][A-Za-z0-9+-.]*\:|#|\/)/;
  class LinkDialog {
    constructor(context) {
      this.context = context;
      this.ui = $__default.default.summernote.ui;
      this.$body = $__default.default(document.body);
      this.$editor = context.layoutInfo.editor;
      this.options = context.options;
      this.lang = this.options.langInfo;
      context.memo("help.linkDialog.show", this.options.langInfo.help["linkDialog.show"]);
    }
    initialize() {
      const $container = this.options.dialogsInBody ? this.$body : this.options.container;
      const body = [
        '<div class="form-group note-form-group">',
        `<label for="note-dialog-link-txt-${this.options.id}" class="note-form-label">${this.lang.link.textToDisplay}</label>`,
        `<input id="note-dialog-link-txt-${this.options.id}" class="note-link-text form-control note-form-control note-input" type="text"/>`,
        "</div>",
        '<div class="form-group note-form-group">',
        `<label for="note-dialog-link-url-${this.options.id}" class="note-form-label">${this.lang.link.url}</label>`,
        `<input id="note-dialog-link-url-${this.options.id}" class="note-link-url form-control note-form-control note-input" type="text" value="http://"/>`,
        "</div>",
        !this.options.disableLinkTarget ? $__default.default("<div></div>").append(this.ui.checkbox({
          className: "sn-checkbox-open-in-new-window",
          text: this.lang.link.openInNewWindow,
          checked: true
        }).render()).html() : ""
      ].join("");
      const buttonClass = "btn btn-primary note-btn note-btn-primary note-link-btn";
      const footer = `<button type="button" class="${buttonClass}" disabled>${this.lang.link.insert}</button>`;
      this.$dialog = this.ui.dialog({
        className: "link-dialog",
        title: this.lang.link.insert,
        fade: this.options.dialogsFade,
        body,
        footer,
        lang: this.lang
      }).render().appendTo($container);
    }
    destroy() {
      this.ui.hideDialog(this.$dialog);
      this.$dialog.remove();
    }
    bindEnterKey($input, $btn) {
      $input.on("keypress", (event) => {
        if (event.keyCode === key.code.ENTER) {
          event.preventDefault();
          $btn.trigger("click");
        }
      });
    }
    checkLinkUrl(linkUrl) {
      if (this.options.onCreateLink) {
        return linkUrl;
      }
      if (MAILTO_PATTERN.test(linkUrl)) {
        return "mailto:" + linkUrl;
      } else if (TEL_PATTERN.test(linkUrl)) {
        return "tel:" + linkUrl;
      } else if (!URL_SCHEME_PATTERN.test(linkUrl)) {
        return "http://" + linkUrl;
      }
      return linkUrl;
    }
    onCheckLinkUrl($input) {
      $input.on("blur", (event) => {
        event.target.value = event.target.value == "" ? "" : this.checkLinkUrl(event.target.value);
      });
    }
    /**
     * toggle update button
     */
    toggleLinkBtn($linkBtn, $linkText, $linkUrl) {
      this.ui.toggleBtn($linkBtn, $linkText.val() && $linkUrl.val());
    }
    /**
     * Show link dialog and set event handlers on dialog controls.
     *
     * @param {Object} linkInfo
     * @return {Promise}
     */
    showLinkDialog(linkInfo) {
      return $__default.default.Deferred((deferred) => {
        const $linkText = this.$dialog.find(".note-link-text");
        const $linkUrl = this.$dialog.find(".note-link-url");
        const $linkBtn = this.$dialog.find(".note-link-btn");
        const $openInNewWindow = this.$dialog.find(".sn-checkbox-open-in-new-window input[type=checkbox]");
        this.ui.onDialogShown(this.$dialog, () => {
          this.context.triggerEvent("dialog.shown");
          if (!linkInfo.url && func.isValidUrl(linkInfo.text)) {
            linkInfo.url = this.checkLinkUrl(linkInfo.text);
          }
          $linkText.on("input paste propertychange", () => {
            let text = $linkText.val();
            let div = document.createElement("div");
            div.innerText = text;
            text = div.innerHTML;
            linkInfo.text = text;
            this.toggleLinkBtn($linkBtn, $linkText, $linkUrl);
          }).val(linkInfo.text);
          $linkUrl.on("input paste propertychange", () => {
            if (!linkInfo.text) {
              $linkText.val($linkUrl.val());
            }
            this.toggleLinkBtn($linkBtn, $linkText, $linkUrl);
          }).val(linkInfo.url);
          if (!env.isSupportTouch) {
            $linkUrl.trigger("focus");
          }
          this.toggleLinkBtn($linkBtn, $linkText, $linkUrl);
          this.bindEnterKey($linkUrl, $linkBtn);
          this.bindEnterKey($linkText, $linkBtn);
          this.onCheckLinkUrl($linkUrl);
          const isNewWindowChecked = linkInfo.isNewWindow !== void 0 ? linkInfo.isNewWindow : this.context.options.linkTargetBlank;
          $openInNewWindow.prop("checked", isNewWindowChecked);
          $linkBtn.one("click", (event) => {
            event.preventDefault();
            deferred.resolve({
              range: linkInfo.range,
              url: $linkUrl.val(),
              text: $linkText.val(),
              isNewWindow: $openInNewWindow.is(":checked")
            });
            this.ui.hideDialog(this.$dialog);
          });
        });
        this.ui.onDialogHidden(this.$dialog, () => {
          $linkText.off();
          $linkUrl.off();
          $linkBtn.off();
          if (deferred.state() === "pending") {
            deferred.reject();
          }
        });
        this.ui.showDialog(this.$dialog);
      }).promise();
    }
    /**
     * @param {Object} layoutInfo
     */
    show() {
      const linkInfo = this.context.invoke("editor.getLinkInfo");
      this.context.invoke("editor.saveRange");
      this.showLinkDialog(linkInfo).then((linkInfo2) => {
        this.context.invoke("editor.restoreRange");
        this.context.invoke("editor.createLink", linkInfo2);
      }).fail(() => {
        this.context.invoke("editor.restoreRange");
      });
    }
  }
  class LinkPopover {
    constructor(context) {
      this.context = context;
      this.ui = $__default.default.summernote.ui;
      this.options = context.options;
      this.events = {
        "summernote.keyup summernote.mouseup summernote.change summernote.scroll": () => {
          this.update();
        },
        "summernote.disable summernote.dialog.shown": () => {
          this.hide();
        },
        "summernote.blur": (we, event) => {
          if (event.originalEvent && event.originalEvent.relatedTarget) {
            if (!this.$popover[0].contains(event.originalEvent.relatedTarget)) {
              this.hide();
            }
          } else {
            this.hide();
          }
        }
      };
    }
    shouldInitialize() {
      return !lists.isEmpty(this.options.popover.link);
    }
    initialize() {
      this.$popover = this.ui.popover({
        className: "note-link-popover",
        callback: ($node) => {
          const $content2 = $node.find(".popover-content,.note-popover-content");
          $content2.prepend('<span><a target="_blank"></a>&nbsp;</span>');
        }
      }).render().appendTo(this.options.container);
      const $content = this.$popover.find(".popover-content,.note-popover-content");
      this.context.invoke("buttons.build", $content, this.options.popover.link);
      this.$popover.on("mousedown", (event) => {
        event.preventDefault();
      });
    }
    destroy() {
      this.$popover.remove();
    }
    update() {
      if (!this.context.invoke("editor.hasFocus")) {
        this.hide();
        return;
      }
      const rng = this.context.invoke("editor.getLastRange");
      if (rng.isCollapsed() && rng.isOnAnchor()) {
        const anchor = dom.ancestor(rng.sc, dom.isAnchor);
        const href = $__default.default(anchor).attr("href");
        this.$popover.find("a").attr("href", href != null ? href : null).text(href != null ? href : "");
        const pos = dom.posFromPlaceholder(anchor);
        const containerOffset = $__default.default(this.options.container).offset();
        pos.top -= containerOffset.top;
        pos.left -= containerOffset.left;
        this.$popover.css({
          display: "block",
          left: pos.left,
          top: pos.top
        });
      } else {
        this.hide();
      }
    }
    hide() {
      this.$popover.hide();
    }
  }
  class ImageDialog {
    constructor(context) {
      this.context = context;
      this.ui = $__default.default.summernote.ui;
      this.$body = $__default.default(document.body);
      this.$editor = context.layoutInfo.editor;
      this.options = context.options;
      this.lang = this.options.langInfo;
    }
    initialize() {
      let imageLimitation = "";
      if (this.options.maximumImageFileSize) {
        const unit = Math.floor(Math.log(this.options.maximumImageFileSize) / Math.log(1024));
        const readableSize = (this.options.maximumImageFileSize / Math.pow(1024, unit)).toFixed(2) * 1 + " " + " KMGTP"[unit] + "B";
        imageLimitation = `<small>${this.lang.image.maximumFileSize + " : " + readableSize}</small>`;
      }
      const $container = this.options.dialogsInBody ? this.$body : this.options.container;
      const body = [
        '<div class="form-group note-form-group note-group-select-from-files">',
        '<label for="note-dialog-image-file-' + this.options.id + '" class="note-form-label">' + this.lang.image.selectFromFiles + "</label>",
        '<input id="note-dialog-image-file-' + this.options.id + '" class="note-image-input form-control-file note-form-control note-input" ',
        ' type="file" name="files" accept="' + this.options.acceptImageFileTypes + '" multiple="multiple"/>',
        imageLimitation,
        "</div>",
        '<div class="form-group note-group-image-url">',
        '<label for="note-dialog-image-url-' + this.options.id + '" class="note-form-label">' + this.lang.image.url + "</label>",
        '<input id="note-dialog-image-url-' + this.options.id + '" class="note-image-url form-control note-form-control note-input" type="text"/>',
        "</div>"
      ].join("");
      const buttonClass = "btn btn-primary note-btn note-btn-primary note-image-btn";
      const footer = `<button type="button" class="${buttonClass}" disabled>${this.lang.image.insert}</button>`;
      this.$dialog = this.ui.dialog({
        title: this.lang.image.insert,
        fade: this.options.dialogsFade,
        body,
        footer,
        lang: this.lang
      }).render().appendTo($container);
    }
    destroy() {
      this.ui.hideDialog(this.$dialog);
      this.$dialog.remove();
    }
    bindEnterKey($input, $btn) {
      $input.on("keypress", (event) => {
        if (event.keyCode === key.code.ENTER) {
          event.preventDefault();
          $btn.trigger("click");
        }
      });
    }
    show() {
      this.context.invoke("editor.saveRange");
      this.showImageDialog().then((data) => {
        this.ui.hideDialog(this.$dialog);
        this.context.invoke("editor.restoreRange");
        if (typeof data === "string") {
          if (this.options.callbacks.onImageLinkInsert) {
            this.context.triggerEvent("image.link.insert", data);
          } else {
            this.context.invoke("editor.insertImage", data);
          }
        } else {
          this.context.invoke("editor.insertImagesOrCallback", data);
        }
      }).fail(() => {
        this.context.invoke("editor.restoreRange");
      });
    }
    /**
     * show image dialog
     *
     * @param {jQuery} $dialog
     * @return {Promise}
     */
    showImageDialog() {
      return $__default.default.Deferred((deferred) => {
        const $imageInput = this.$dialog.find(".note-image-input");
        const $imageUrl = this.$dialog.find(".note-image-url");
        const $imageBtn = this.$dialog.find(".note-image-btn");
        this.ui.onDialogShown(this.$dialog, () => {
          this.context.triggerEvent("dialog.shown");
          $imageInput.replaceWith($imageInput.clone().on("change", (event) => {
            deferred.resolve(event.target.files || event.target.value);
          }).val(""));
          $imageUrl.on("input paste propertychange", () => {
            this.ui.toggleBtn($imageBtn, $imageUrl.val());
          }).val("");
          if (!env.isSupportTouch) {
            $imageUrl.trigger("focus");
          }
          $imageBtn.on("click", (event) => {
            event.preventDefault();
            deferred.resolve($imageUrl.val());
          });
          this.bindEnterKey($imageUrl, $imageBtn);
        });
        this.ui.onDialogHidden(this.$dialog, () => {
          $imageInput.off();
          $imageUrl.off();
          $imageBtn.off();
          if (deferred.state() === "pending") {
            deferred.reject();
          }
        });
        this.ui.showDialog(this.$dialog);
      });
    }
  }
  class ImagePopover {
    constructor(context) {
      this.context = context;
      this.ui = $__default.default.summernote.ui;
      this.editable = context.layoutInfo.editable[0];
      this.options = context.options;
      this.events = {
        "summernote.disable summernote.dialog.shown": () => {
          this.hide();
        },
        "summernote.blur": (we, event) => {
          if (event.originalEvent && event.originalEvent.relatedTarget) {
            if (!this.$popover[0].contains(event.originalEvent.relatedTarget)) {
              this.hide();
            }
          } else {
            this.hide();
          }
        }
      };
    }
    shouldInitialize() {
      return !lists.isEmpty(this.options.popover.image);
    }
    initialize() {
      this.$popover = this.ui.popover({
        className: "note-image-popover"
      }).render().appendTo(this.options.container);
      const $content = this.$popover.find(".popover-content,.note-popover-content");
      this.context.invoke("buttons.build", $content, this.options.popover.image);
      this.$popover.on("mousedown", (event) => {
        event.preventDefault();
      });
    }
    destroy() {
      this.$popover.remove();
    }
    update(target, event) {
      if (dom.isImg(target)) {
        const position2 = $__default.default(target).offset();
        const containerOffset = $__default.default(this.options.container).offset();
        let pos = {};
        if (this.options.popatmouse && event) {
          pos.left = event.pageX - 20;
          pos.top = event.pageY;
        } else {
          pos = position2;
        }
        pos.top -= containerOffset.top;
        pos.left -= containerOffset.left;
        this.$popover.css({
          display: "block",
          left: pos.left,
          top: pos.top
        });
      } else {
        this.hide();
      }
    }
    hide() {
      this.$popover.hide();
    }
  }
  class TablePopover {
    constructor(context) {
      this.context = context;
      this.ui = $__default.default.summernote.ui;
      this.options = context.options;
      this.onSelectionChange = () => this.updateButtons();
      this.events = {
        "summernote.mousedown": (we, event) => {
          this.update(event.target);
        },
        "summernote.keyup summernote.scroll summernote.change": () => {
          this.update();
        },
        "summernote.disable summernote.dialog.shown": () => {
          this.hide();
        },
        "summernote.blur": (we, event) => {
          if (event.originalEvent && event.originalEvent.relatedTarget) {
            if (!this.$popover[0].contains(event.originalEvent.relatedTarget)) {
              this.hide();
            }
          } else {
            this.hide();
          }
        }
      };
    }
    shouldInitialize() {
      return !lists.isEmpty(this.options.popover.table);
    }
    initialize() {
      this.$popover = this.ui.popover({
        className: "note-table-popover"
      }).render().appendTo(this.options.container);
      const $content = this.$popover.find(".popover-content,.note-popover-content");
      this.context.invoke("buttons.build", $content, this.options.popover.table);
      if (env.isFF) {
        document.execCommand("enableInlineTableEditing", false, false);
      }
      this.$popover.on("mousedown", (event) => {
        event.preventDefault();
      });
      document.addEventListener("selectionchange", this.onSelectionChange);
    }
    destroy() {
      document.removeEventListener("selectionchange", this.onSelectionChange);
      this.$popover.remove();
    }
    update(target) {
      if (this.context.isDisabled()) {
        return false;
      }
      const hasOwnPopover = dom.isImg(target) || dom.ancestor(target, dom.isAnchor);
      const isCell2 = dom.isCell(target) || dom.isCell(target == null ? void 0 : target.parentElement) || !hasOwnPopover && !!dom.ancestor(target, dom.isCell);
      if (isCell2) {
        const pos = dom.posFromPlaceholder(target);
        const containerOffset = $__default.default(this.options.container).offset();
        pos.top -= containerOffset.top;
        pos.left -= containerOffset.left;
        this.$popover.css({
          display: "block",
          left: pos.left,
          top: pos.top
        });
        this.updateButtons();
      } else {
        this.hide();
      }
      return isCell2;
    }
    /** Let only those buttons be used that can change the selected cells. */
    updateButtons() {
      if (this.$popover.css("display") === "none") {
        return;
      }
      const cells = this.context.invoke("cellSelection.getCells") || [];
      const { table } = this.context.modules.editor;
      this.ui.toggleBtn(this.$popover.find(".note-btn-merge-cells"), table.canMerge(cells));
      this.ui.toggleBtn(this.$popover.find(".note-btn-split-cell"), cells.some((cell) => table.canSplit(cell)));
    }
    hide() {
      this.$popover.hide();
    }
  }
  class VideoDialog {
    constructor(context) {
      this.context = context;
      this.ui = $__default.default.summernote.ui;
      this.$body = $__default.default(document.body);
      this.$editor = context.layoutInfo.editor;
      this.options = context.options;
      this.lang = this.options.langInfo;
    }
    initialize() {
      const $container = this.options.dialogsInBody ? this.$body : this.options.container;
      const body = [
        '<div class="form-group note-form-group row-fluid">',
        `<label for="note-dialog-video-url-${this.options.id}" class="note-form-label">${this.lang.video.url} <small class="text-muted">${this.lang.video.providers}</small></label>`,
        `<input id="note-dialog-video-url-${this.options.id}" class="note-video-url form-control note-form-control note-input" type="text"/>`,
        "</div>"
      ].join("");
      const buttonClass = "btn btn-primary note-btn note-btn-primary note-video-btn";
      const footer = `<button type="button" class="${buttonClass}" disabled>${this.lang.video.insert}</button>`;
      this.$dialog = this.ui.dialog({
        title: this.lang.video.insert,
        fade: this.options.dialogsFade,
        body,
        footer,
        lang: this.lang
      }).render().appendTo($container);
    }
    destroy() {
      this.ui.hideDialog(this.$dialog);
      this.$dialog.remove();
    }
    bindEnterKey($input, $btn) {
      $input.on("keypress", (event) => {
        if (event.keyCode === key.code.ENTER) {
          event.preventDefault();
          $btn.trigger("click");
        }
      });
    }
    createVideoNode(url) {
      const ytRegExp = /(?:youtu\.be\/|youtube\.com\/(?:[^\/\n\s]+\/\S+\/|(?:v|e(?:mbed)?)\/|\S*?[?&]v=|shorts\/|live\/))([^&\n?]+)(?:.*[?&]t=([^&\n]+))?.*/;
      const ytRegExpForStart = /^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?$/;
      const ytMatch = url.match(ytRegExp);
      const gdRegExp = /(?:\.|\/\/)drive\.google\.com\/file\/d\/(.[a-zA-Z0-9_-]*)\/view/;
      const gdMatch = url.match(gdRegExp);
      const igRegExp = /(?:www\.|\/\/)instagram\.com\/(reel|p)\/(.[a-zA-Z0-9_-]*)/;
      const igMatch = url.match(igRegExp);
      const vRegExp = /\/\/vine\.co\/v\/([a-zA-Z0-9]+)/;
      const vMatch = url.match(vRegExp);
      const vimRegExp = /\/\/(player\.)?vimeo\.com\/([a-z]*\/)*(\d+)[?]?.*/;
      const vimMatch = url.match(vimRegExp);
      const dmRegExp = /.+dailymotion.com\/(video|hub)\/([^_]+)[^#]*(#video=([^_&]+))?/;
      const dmMatch = url.match(dmRegExp);
      const youkuRegExp = /\/\/v\.youku\.com\/v_show\/id_(\w+)=*\.html/;
      const youkuMatch = url.match(youkuRegExp);
      const peerTubeRegExp = /\/\/(.*)\/videos\/watch\/([^?]*)(.*)/;
      const peerTubeMatch = url.match(peerTubeRegExp);
      const qqRegExp = /\/\/v\.qq\.com.*?vid=(.+)/;
      const qqMatch = url.match(qqRegExp);
      const qqRegExp2 = /\/\/v\.qq\.com\/x?\/?(page|cover).*?\/([^\/]+)\.html\??.*/;
      const qqMatch2 = url.match(qqRegExp2);
      const mp4RegExp = /^.+.(mp4|m4v)$/;
      const mp4Match = url.match(mp4RegExp);
      const oggRegExp = /^.+.(ogg|ogv)$/;
      const oggMatch = url.match(oggRegExp);
      const webmRegExp = /^.+.(webm)$/;
      const webmMatch = url.match(webmRegExp);
      const fbRegExp = /(?:www\.|\/\/)facebook\.com\/([^\/]+)\/videos\/([0-9]+)/;
      const fbMatch = url.match(fbRegExp);
      let $video;
      if (ytMatch && ytMatch[1].length === 11) {
        const youtubeId = ytMatch[1];
        var start = 0;
        if (typeof ytMatch[2] !== "undefined") {
          const ytMatchForStart = ytMatch[2].match(ytRegExpForStart);
          if (ytMatchForStart) {
            for (var n = [3600, 60, 1], i = 0, r = n.length; i < r; i++) {
              start += typeof ytMatchForStart[i + 1] !== "undefined" ? n[i] * parseInt(ytMatchForStart[i + 1], 10) : 0;
            }
          } else {
            start = parseInt(ytMatch[2], 10);
          }
        }
        $video = $__default.default("<iframe>").attr("frameborder", 0).attr("src", "//www.youtube.com/embed/" + youtubeId + (start > 0 ? "?start=" + start : "")).attr("width", "640").attr("height", "360");
      } else if (gdMatch && gdMatch[0].length) {
        $video = $__default.default("<iframe>").attr("frameborder", 0).attr("src", "https://drive.google.com/file/d/" + gdMatch[1] + "/preview").attr("width", "640").attr("height", "480");
      } else if (igMatch && igMatch[0].length) {
        $video = $__default.default("<iframe>").attr("frameborder", 0).attr("src", "https://instagram.com/p/" + igMatch[2] + "/embed/").attr("width", "612").attr("height", "710").attr("scrolling", "no").attr("allowtransparency", "true");
      } else if (vMatch && vMatch[0].length) {
        $video = $__default.default("<iframe>").attr("frameborder", 0).attr("src", vMatch[0] + "/embed/simple").attr("width", "600").attr("height", "600").attr("class", "vine-embed");
      } else if (vimMatch && vimMatch[3].length) {
        $video = $__default.default("<iframe webkitallowfullscreen mozallowfullscreen allowfullscreen>").attr("frameborder", 0).attr("src", "//player.vimeo.com/video/" + vimMatch[3]).attr("width", "640").attr("height", "360");
      } else if (dmMatch && dmMatch[2].length) {
        $video = $__default.default("<iframe>").attr("frameborder", 0).attr("src", "//www.dailymotion.com/embed/video/" + dmMatch[2]).attr("width", "640").attr("height", "360");
      } else if (youkuMatch && youkuMatch[1].length) {
        $video = $__default.default("<iframe webkitallowfullscreen mozallowfullscreen allowfullscreen>").attr("frameborder", 0).attr("height", "498").attr("width", "510").attr("src", "//player.youku.com/embed/" + youkuMatch[1]);
      } else if (peerTubeMatch && peerTubeMatch[0].length) {
        const params = ["start", "stop", "loop", "autoplay", "muted"].map((name) => {
          const param = peerTubeMatch[3].match(new RegExp("[?&](" + name + "=\\w+)"));
          return param && param[1];
        }).filter(Boolean);
        $video = $__default.default('<iframe allowfullscreen sandbox="allow-same-origin allow-scripts allow-popups">').attr("frameborder", 0).attr("src", "//" + peerTubeMatch[1] + "/videos/embed/" + peerTubeMatch[2] + (params.length ? "?" + params.join("&") : "")).attr("width", "560").attr("height", "315");
      } else if (qqMatch && qqMatch[1].length || qqMatch2 && qqMatch2[2].length) {
        const vid = qqMatch && qqMatch[1].length ? qqMatch[1] : qqMatch2[2];
        $video = $__default.default("<iframe webkitallowfullscreen mozallowfullscreen allowfullscreen>").attr("frameborder", 0).attr("height", "310").attr("width", "500").attr("src", "https://v.qq.com/txp/iframe/player.html?vid=" + vid + "&amp;auto=0");
      } else if (mp4Match || oggMatch || webmMatch) {
        $video = $__default.default("<video controls>").attr("src", url).attr("width", "640").attr("height", "360");
      } else if (fbMatch && fbMatch[0].length) {
        $video = $__default.default("<iframe>").attr("frameborder", 0).attr("src", "https://www.facebook.com/plugins/video.php?href=" + encodeURIComponent(fbMatch[0]) + "&show_text=0&width=560").attr("width", "560").attr("height", "301").attr("scrolling", "no").attr("allowtransparency", "true");
      } else {
        return false;
      }
      $video.addClass("note-video-clip");
      return $video[0];
    }
    show() {
      const text = this.context.invoke("editor.getSelectedText");
      this.context.invoke("editor.saveRange");
      this.showVideoDialog(text).then((url) => {
        this.ui.hideDialog(this.$dialog);
        this.context.invoke("editor.restoreRange");
        const $node = this.createVideoNode(url);
        if ($node) {
          this.context.invoke("editor.insertNode", $node);
        }
      }).fail(() => {
        this.context.invoke("editor.restoreRange");
      });
    }
    /**
     * show video dialog
     *
     * @param {jQuery} $dialog
     * @return {Promise}
     */
    showVideoDialog() {
      return $__default.default.Deferred((deferred) => {
        const $videoUrl = this.$dialog.find(".note-video-url");
        const $videoBtn = this.$dialog.find(".note-video-btn");
        this.ui.onDialogShown(this.$dialog, () => {
          this.context.triggerEvent("dialog.shown");
          $videoUrl.on("input paste propertychange", () => {
            this.ui.toggleBtn($videoBtn, $videoUrl.val());
          });
          if (!env.isSupportTouch) {
            $videoUrl.trigger("focus");
          }
          $videoBtn.on("click", (event) => {
            event.preventDefault();
            deferred.resolve($videoUrl.val());
          });
          this.bindEnterKey($videoUrl, $videoBtn);
        });
        this.ui.onDialogHidden(this.$dialog, () => {
          $videoUrl.off();
          $videoBtn.off();
          if (deferred.state() === "pending") {
            deferred.reject();
          }
        });
        this.ui.showDialog(this.$dialog);
      });
    }
  }
  class HelpDialog {
    constructor(context) {
      this.context = context;
      this.ui = $__default.default.summernote.ui;
      this.$body = $__default.default(document.body);
      this.$editor = context.layoutInfo.editor;
      this.options = context.options;
      this.lang = this.options.langInfo;
    }
    initialize() {
      const $container = this.options.dialogsInBody ? this.$body : this.options.container;
      const body = [
        '<p class="text-center">',
        '<a href="http://summernote.org/" target="_blank" rel="noopener noreferrer">Summernote ' + $__default.default.summernote.version + "</a> \xB7 ",
        '<a href="https://github.com/summernote/summernote" target="_blank" rel="noopener noreferrer">Project</a> \xB7 ',
        '<a href="https://github.com/summernote/summernote/issues" target="_blank" rel="noopener noreferrer">Issues</a>',
        "</p>"
      ].join("");
      this.$dialog = this.ui.dialog({
        title: this.lang.options.help,
        fade: this.options.dialogsFade,
        body: this.createShortcutList(),
        footer: body,
        lang: this.lang,
        callback: ($node) => {
          $node.find(".modal-body,.note-modal-body").css({
            "max-height": 300,
            "overflow": "scroll"
          });
        }
      }).render().appendTo($container);
    }
    destroy() {
      this.ui.hideDialog(this.$dialog);
      this.$dialog.remove();
    }
    createShortcutList() {
      const keyMap = this.options.keyMap[env.isMac ? "mac" : "pc"];
      const keys = Object.keys(keyMap).filter((key2) => !(this.options.tabDisable && /(^|\+)TAB$/.test(key2)));
      return keys.map((key2) => {
        const command = keyMap[key2];
        const $row = $__default.default('<div><div class="help-list-item"></div></div>');
        $row.append($__default.default("<label><kbd>" + key2 + "</kdb></label>").css({
          "width": 180,
          "margin-right": 10
        })).append($__default.default("<span></span>").html(this.context.memo("help." + command) || command));
        return $row.html();
      }).join("");
    }
    /**
     * show help dialog
     *
     * @return {Promise}
     */
    showHelpDialog() {
      return $__default.default.Deferred((deferred) => {
        this.ui.onDialogShown(this.$dialog, () => {
          this.context.triggerEvent("dialog.shown");
          deferred.resolve();
        });
        this.ui.showDialog(this.$dialog);
      }).promise();
    }
    show() {
      this.context.invoke("editor.saveRange");
      this.showHelpDialog().then(() => {
        this.context.invoke("editor.restoreRange");
      });
    }
  }
  const AIRMODE_POPOVER_X_OFFSET = -5;
  const AIRMODE_POPOVER_Y_OFFSET = 5;
  class AirPopover {
    constructor(context) {
      this.context = context;
      this.ui = $__default.default.summernote.ui;
      this.options = context.options;
      this.hidable = true;
      this.onContextmenu = false;
      this.pageX = null;
      this.pageY = null;
      this.events = {
        "summernote.contextmenu": (event) => {
          if (this.options.editing) {
            event.preventDefault();
            event.stopPropagation();
            this.onContextmenu = true;
            this.update(true);
          }
        },
        "summernote.mousedown": (we, event) => {
          this.pageX = event.pageX;
          this.pageY = event.pageY;
        },
        "summernote.keyup summernote.mouseup summernote.scroll": (we, event) => {
          if (this.options.editing && !this.onContextmenu) {
            if (event.type == "keyup") {
              let range2 = this.context.invoke("editor.getLastRange");
              let wordRange = range2.getWordRange();
              const bnd = func.rect2bnd(lists.last(wordRange.getClientRects()));
              this.pageX = bnd.left;
              this.pageY = bnd.top;
            } else if (event.type !== "scroll") {
              this.pageX = event.pageX;
              this.pageY = event.pageY;
            }
            if (typeof this.pageX === "number") {
              this.update();
            }
          }
          this.onContextmenu = false;
        },
        "summernote.disable summernote.change summernote.dialog.shown summernote.blur": () => {
          this.hide();
        },
        "summernote.focusout": () => {
          if (!this.$popover.is(":active,:focus")) {
            this.hide();
          }
        }
      };
    }
    shouldInitialize() {
      return this.options.airMode && !lists.isEmpty(this.options.popover.air);
    }
    initialize() {
      this.$popover = this.ui.popover({
        className: "note-air-popover"
      }).render().appendTo(this.options.container);
      const $content = this.$popover.find(".popover-content,.note-popover-content");
      this.context.invoke("buttons.build", $content, this.options.popover.air);
      this.$popover.on("mousedown", () => {
        this.hidable = false;
      });
      this.$popover.on("mouseup", () => {
        this.hidable = true;
      });
    }
    destroy() {
      this.$popover.remove();
    }
    update(forcelyOpen) {
      const styleInfo = this.context.invoke("editor.currentStyle");
      if (styleInfo.range && (!styleInfo.range.isCollapsed() || forcelyOpen)) {
        let rect = {
          left: this.pageX,
          top: this.pageY
        };
        const containerOffset = $__default.default(this.options.container).offset();
        rect.top -= containerOffset.top;
        rect.left -= containerOffset.left;
        this.$popover.css({
          display: "block",
          left: Math.max(rect.left, 0) + AIRMODE_POPOVER_X_OFFSET,
          top: rect.top + AIRMODE_POPOVER_Y_OFFSET
        });
        this.context.invoke("buttons.updateCurrentStyle", this.$popover);
      } else {
        this.hide();
      }
    }
    updateCodeview(isCodeview) {
      this.ui.toggleBtnActive(this.$popover.find(".btn-codeview"), isCodeview);
      if (isCodeview) {
        this.hide();
      }
    }
    hide() {
      if (this.hidable) {
        this.$popover.hide();
      }
    }
  }
  const POPOVER_DIST = 5;
  const matchOf = ({ match }) => match.global ? new RegExp(match.source, match.flags.replace("g", "")) : match;
  class HintPopover {
    constructor(context) {
      this.context = context;
      this.ui = $__default.default.summernote.ui;
      this.$editable = context.layoutInfo.editable;
      this.options = context.options;
      this.hint = this.options.hint || [];
      this.direction = this.options.hintDirection || "bottom";
      this.hints = Array.isArray(this.hint) ? this.hint : [this.hint];
      this.events = {
        "summernote.keyup": (we, event) => {
          if (!event.isDefaultPrevented()) {
            this.handleKeyup(event);
          }
        },
        "summernote.keydown": (we, event) => {
          this.handleKeydown(event);
        },
        "summernote.disable summernote.dialog.shown summernote.blur": () => {
          this.hide();
        }
      };
    }
    shouldInitialize() {
      return this.hints.length > 0;
    }
    initialize() {
      this.lastWordRange = null;
      this.matchingWord = null;
      this.$popover = this.ui.popover({
        className: "note-hint-popover",
        hideArrow: true,
        direction: ""
      }).render().appendTo(this.options.container);
      this.$popover.hide();
      this.$content = this.$popover.find(".popover-content,.note-popover-content");
      this.$content.on("click", ".note-hint-item", (event) => {
        this.$content.find(".active").removeClass("active");
        $__default.default(event.currentTarget).addClass("active");
        this.replace();
      });
      this.$popover.on("mousedown", (event) => {
        event.preventDefault();
      });
    }
    destroy() {
      this.$popover.remove();
    }
    selectItem($item) {
      this.$content.find(".active").removeClass("active");
      $item.addClass("active");
      this.$content[0].scrollTop = $item[0].offsetTop - this.$content.innerHeight() / 2;
    }
    moveDown() {
      const $current = this.$content.find(".note-hint-item.active");
      const $next = $current.next();
      if ($next.length) {
        this.selectItem($next);
      } else {
        let $nextGroup = $current.parent().next();
        if (!$nextGroup.length) {
          $nextGroup = this.$content.find(".note-hint-group").first();
        }
        this.selectItem($nextGroup.find(".note-hint-item").first());
      }
    }
    moveUp() {
      const $current = this.$content.find(".note-hint-item.active");
      const $prev = $current.prev();
      if ($prev.length) {
        this.selectItem($prev);
      } else {
        let $prevGroup = $current.parent().prev();
        if (!$prevGroup.length) {
          $prevGroup = this.$content.find(".note-hint-group").last();
        }
        this.selectItem($prevGroup.find(".note-hint-item").last());
      }
    }
    replace() {
      const $item = this.$content.find(".note-hint-item.active");
      if ($item.length) {
        var node = this.nodeFromItem($item);
        if (this.matchingWord !== null && this.matchingWord.length === 0) {
          this.lastWordRange.so = this.lastWordRange.eo;
        } else if (this.matchingWord !== null && this.matchingWord.length > 0 && !this.lastWordRange.isCollapsed()) {
          let rangeCompute = this.lastWordRange.eo - this.lastWordRange.so - this.matchingWord.length;
          if (rangeCompute > 0) {
            this.lastWordRange.so += rangeCompute;
          }
        }
        this.context.invoke("editor.beforeCommand");
        this.lastWordRange.insertNode(node);
        if (this.options.hintSelect === "next") {
          var blank = document.createTextNode("");
          $__default.default(node).after(blank);
          range.createFromNodeBefore(blank).select();
        } else {
          range.createFromNodeAfter(node).select();
        }
        this.lastWordRange = null;
        this.hide();
        this.context.invoke("editor.setLastRange");
        this.context.invoke("editor.afterCommand");
      }
    }
    nodeFromItem($item) {
      const hint = this.hints[$item.data("index")];
      const item = $item.data("item");
      let node = hint.content ? hint.content(item) : item;
      if (typeof node === "string") {
        node = dom.createText(node);
      }
      return node;
    }
    createItemTemplates(hintIdx, items) {
      const hint = this.hints[hintIdx];
      return items.map((item, idx) => {
        const $item = $__default.default('<div class="note-hint-item"></div>');
        $item.append(hint.template ? hint.template(item) : item + "");
        $item.data({
          "index": hintIdx,
          "item": item
        });
        if (hintIdx === 0 && idx === 0) {
          $item.addClass("active");
        }
        return $item;
      });
    }
    handleKeydown(event) {
      if (!this.$popover.is(":visible")) {
        return;
      }
      if (event.keyCode === key.code.ENTER) {
        event.preventDefault();
        this.replace();
      } else if (event.keyCode === key.code.UP) {
        event.preventDefault();
        this.moveUp();
      } else if (event.keyCode === key.code.DOWN) {
        event.preventDefault();
        this.moveDown();
      }
    }
    searchKeyword(index, keyword, callback) {
      const hint = this.hints[index];
      const matches = hint && matchOf(hint).exec(keyword);
      if (matches && hint.search) {
        this.matchingWord = matches[0];
        hint.search(matches[1], callback);
      } else {
        callback();
      }
    }
    createGroup(idx, keyword) {
      const $group = $__default.default('<div class="note-hint-group note-hint-group-' + idx + '"></div>');
      this.searchKeyword(idx, keyword, (items) => {
        items = items || [];
        if (items.length) {
          $group.html(this.createItemTemplates(idx, items));
          this.show();
        }
      });
      return $group;
    }
    handleKeyup(event) {
      if (!lists.contains([key.code.ENTER, key.code.UP, key.code.DOWN], event.keyCode)) {
        let range2 = this.context.invoke("editor.getLastRange");
        let wordRange, keyword;
        if (this.options.hintMode === "words") {
          wordRange = range2.getWordsRange(range2);
          keyword = wordRange.toString();
          wordRange = this.hints.map(matchOf).filter((match) => match.test(keyword)).map((match) => range2.getWordsMatchRange(match)).filter(Boolean).pop() || null;
          if (!wordRange) {
            this.hide();
            return;
          }
          keyword = wordRange.toString();
        } else {
          wordRange = range2.getWordRange();
          keyword = wordRange.toString();
        }
        if (this.hints.length && keyword) {
          this.$content.empty();
          const bnd = func.rect2bnd(lists.last(wordRange.getClientRects()));
          const containerOffset = $__default.default(this.options.container).offset();
          if (bnd) {
            bnd.top -= containerOffset.top;
            bnd.left -= containerOffset.left;
            this.$popover.hide();
            this.lastWordRange = wordRange;
            this.hints.forEach((hint, idx) => {
              if (matchOf(hint).test(keyword)) {
                this.createGroup(idx, keyword).appendTo(this.$content);
              }
            });
            this.$content.find(".note-hint-item").first().addClass("active");
            if (this.direction === "top") {
              this.$popover.css({
                left: bnd.left,
                top: bnd.top - this.$popover.outerHeight() - POPOVER_DIST
              });
            } else {
              this.$popover.css({
                left: bnd.left,
                top: bnd.top + bnd.height + POPOVER_DIST
              });
            }
          }
        } else {
          this.hide();
        }
      }
    }
    show() {
      this.$popover.show();
    }
    hide() {
      this.$popover.hide();
    }
  }
  const INLINE_COMMANDS = [
    "bold",
    "italic",
    "underline",
    "strikethrough",
    "superscript",
    "subscript",
    "removeFormat",
    "fontName",
    "fontSize",
    "fontSizeUnit",
    "color",
    "foreColor",
    "backColor"
  ];
  const BLOCK_COMMANDS = [
    "justifyLeft",
    "justifyCenter",
    "justifyRight",
    "justifyFull",
    "formatBlock",
    "lineHeight",
    "insertOrderedList",
    "insertUnorderedList",
    "indent",
    "outdent"
  ];
  const TOGGLES = {
    bold: ["font-bold", "bold"],
    italic: ["font-italic", "italic"],
    underline: ["font-underline", "underline"],
    strikethrough: ["font-strikethrough", "strikethrough"],
    superscript: ["font-superscript", "superscript"],
    subscript: ["font-subscript", "subscript"],
    insertOrderedList: ["list-style", "ordered"],
    insertUnorderedList: ["list-style", "unordered"]
  };
  const KEY_CODE_IME = 229;
  class CellSelection {
    constructor(context) {
      this.context = context;
      this.$editable = context.layoutInfo.editable;
      this.editable = this.$editable[0];
      this.cells = [];
      this.$box = $__default.default('<div class="note-cell-selection"></div>');
      this.from = null;
      this.to = null;
      this.anchor = null;
      this.onMouseMove = this.drag.bind(this);
      this.onMouseUp = this.drop.bind(this);
      this.onSelectionChange = () => {
        if (this.cells.length && !this.to && !this.isCaretInFirstCell()) {
          this.clear();
        }
      };
      this.events = {
        "summernote.mousedown": (we, event) => this.start(event),
        "summernote.mouseup": () => {
          if (this.isActive() && this.context.options.editing) {
            this.context.invoke("airPopover.update", true);
          }
        },
        "summernote.keydown": (we, event) => this.handleKey(event),
        "summernote.copy": (we, event) => this.copy(event),
        "summernote.change": () => {
          if (this.isActive() && !this.editor.table.isRectangle(this.cells)) {
            this.clear();
          }
        },
        "summernote.disable summernote.codeview.toggled": () => this.clear()
      };
    }
    get editor() {
      return this.context.modules.editor;
    }
    initialize() {
      this.$editable.on("beforeinput.cellSelection compositionstart.cellSelection", (event) => {
        const { inputType, isComposing, data } = event.originalEvent;
        if (event.type === "compositionstart") {
          this.replace();
        } else if (inputType === "insertText" && !isComposing && this.isActive()) {
          event.preventDefault();
          this.replace();
          document.execCommand("insertText", false, data);
        }
      }).on("beforecopy.cellSelection beforecut.cellSelection", (event) => {
        if (this.isActive()) {
          event.preventDefault();
        }
      }).on("cut.cellSelection", (event) => {
        if (this.isActive() && !event.isDefaultPrevented()) {
          this.copy(event);
          this.empty();
        }
      });
      document.addEventListener("selectionchange", this.onSelectionChange);
      BLOCK_COMMANDS.forEach((name) => this.extend(name, false));
      INLINE_COMMANDS.forEach((name) => this.extend(name, true));
    }
    destroy() {
      this.clear();
      this.$editable.off(".cellSelection");
      document.removeEventListener("selectionchange", this.onSelectionChange);
    }
    /** Whether cells are selected. An undo, for example, replaces them. */
    isActive() {
      if (this.cells.length && !this.cells.every((cell) => this.editable.contains(cell))) {
        this.clear();
      }
      return this.cells.length > 0;
    }
    /**
     * Get the selected cells, those that a text selection goes across, or the one
     * at the caret.
     */
    getCells() {
      if (this.isActive()) {
        return this.cells;
      }
      let rng = range.create();
      if (!rng || !this.editable.contains(rng.sc)) {
        rng = this.editor.getLastRange();
      }
      const cells = this.editor.table.findCells(rng.sc, rng.ec);
      const last2 = dom.ancestor(rng.ec, dom.isCell);
      if (cells.length > 1 && dom.isLeftEdgePointOf(rng.getEndPoint(), last2)) {
        const all2 = Array.from(last2.closest("table").rows).flatMap((row) => Array.from(row.cells));
        return this.editor.table.findCells(rng.sc, all2[all2.indexOf(last2) - 1] || rng.sc);
      }
      return cells;
    }
    clear() {
      this.stop();
      this.cells = [];
      this.$box.detach();
      this.$editable.removeClass("note-selecting-cells");
    }
    stop() {
      this.to = null;
      document.removeEventListener("mousemove", this.onMouseMove, true);
      document.removeEventListener("mouseup", this.onMouseUp, true);
    }
    /** @return whether several cells are between the two nodes */
    select(from2, to) {
      const cells = this.editor.table.findCells(from2, to);
      if (cells.length < 2) {
        return false;
      }
      if (!this.cells.length) {
        this.$editable.addClass("note-selecting-cells");
        this.$box.appendTo(this.context.layoutInfo.editingArea);
        requestAnimationFrame(() => this.follow());
      }
      this.cells = cells;
      this.draw();
      return true;
    }
    start(event) {
      const isExtending = event.shiftKey && event.button === 0 && !event.isDefaultPrevented() && !this.context.isDisabled();
      const from2 = this.isActive() ? this.from : document.getSelection().anchorNode;
      if (isExtending && from2 && this.editable.contains(from2) && this.select(from2, event.target)) {
        event.preventDefault();
        this.from = from2;
        this.editor.focus();
        this.track(event.target);
        return;
      }
      this.clear();
      if (event.button === 0 && !event.isDefaultPrevented() && !this.context.isDisabled() && dom.ancestor(event.target, dom.isCell)) {
        this.from = isExtending && from2 ? from2 : event.target;
        this.anchor = this.getCaretPosition(event);
        this.track(event.target);
      }
    }
    track(target) {
      this.to = dom.ancestor(target, dom.isCell);
      document.addEventListener("mousemove", this.onMouseMove, true);
      document.addEventListener("mouseup", this.onMouseUp, true);
    }
    drag(event) {
      if (!(event.buttons & 1)) {
        this.drop(event);
        return;
      }
      const target = document.elementsFromPoint(event.clientX, event.clientY).find((element) => element !== this.editable && this.editable.contains(element));
      const to = dom.ancestor(target, dom.isCell);
      if (!target || to === this.to || dom.isTable(target) || /^T/.test(target.nodeName) && !to) {
        return;
      }
      this.to = to || target;
      if (this.select(this.from, target)) {
        this.context.invoke("tablePopover.hide");
      } else if (this.cells.length) {
        this.cells = [];
        this.$box.detach();
        this.$editable.removeClass("note-selecting-cells");
      }
    }
    drop(event) {
      this.stop();
      if (this.isActive()) {
        this.moveCaret();
        this.context.invoke("tablePopover.update", this.cells[this.cells.length - 1]);
        return;
      }
      const rng = range.create();
      const end = this.getCaretPosition(event);
      if (this.anchor && end && rng && dom.isCell(rng.sc.childNodes[rng.so]) && this.editable.contains(rng.sc)) {
        const { offsetNode, offset } = this.anchor;
        document.getSelection().setBaseAndExtent(offsetNode, offset, end.offsetNode, end.offset);
        this.editor.setLastRange();
      }
    }
    getCaretPosition(event) {
      var _a;
      const position2 = (_a = document.caretPositionFromPoint) == null ? void 0 : _a.call(document, event.clientX, event.clientY);
      return position2 && this.editable.contains(position2.offsetNode) ? position2 : null;
    }
    selectContents(cell) {
      this.editor.setLastRange(range.create(cell, 0, cell, dom.nodeLength(cell)).normalize().select());
    }
    moveCaret() {
      this.editor.setLastRange(range.create(this.cells[0], 0).normalize().select());
    }
    isCaretInFirstCell() {
      const rng = range.create();
      return !!rng && rng.isCollapsed() && this.cells[0].contains(rng.sc);
    }
    /** Keep the box over the cells, whatever moves them: scrolling, a new size, a command. */
    follow() {
      if (this.isActive()) {
        this.draw();
        requestAnimationFrame(() => this.follow());
      }
    }
    draw() {
      const rects = this.cells.map((cell) => cell.getBoundingClientRect());
      const box = {
        top: Math.min(...rects.map((rect) => rect.top)),
        left: Math.min(...rects.map((rect) => rect.left)),
        bottom: Math.max(...rects.map((rect) => rect.bottom)),
        right: Math.max(...rects.map((rect) => rect.right))
      };
      for (let node = this.cells[0].closest("table"); this.editable.contains(node); node = node.parentElement) {
        if (getComputedStyle(node).overflow !== "visible") {
          const rect = node.getBoundingClientRect();
          box.top = Math.max(box.top, rect.top);
          box.left = Math.max(box.left, rect.left);
          box.bottom = Math.min(box.bottom, rect.bottom);
          box.right = Math.min(box.right, rect.right);
        }
      }
      const area = this.context.layoutInfo.editingArea[0].getBoundingClientRect();
      this.$box.css({
        top: box.top - area.top,
        left: box.left - area.left,
        width: Math.max(box.right - box.left, 0),
        height: Math.max(box.bottom - box.top, 0),
        display: box.right > box.left && box.bottom > box.top ? "block" : "none"
      });
    }
    handleKey(event) {
      var _a, _b;
      if (!this.isActive() || event.isDefaultPrevented() || ((_a = event.originalEvent) == null ? void 0 : _a.isComposing)) {
        return;
      }
      const isShortCut = event.metaKey || event.ctrlKey && !event.altKey;
      if (((_b = event.key) == null ? void 0 : _b.length) === 1 && !isShortCut && event.keyCode !== KEY_CODE_IME && event.keyCode !== key.code.SPACE) {
        this.replace();
      } else if (key.isRemove(event.keyCode)) {
        event.preventDefault();
        this.empty();
      } else if (key.isMove(event.keyCode) || key.isNavigation(event.keyCode) || [key.code.ESCAPE, key.code.ENTER, key.code.TAB].includes(event.keyCode)) {
        this.clear();
      }
    }
    blank() {
      this.cells.filter((cell) => cell.innerHTML !== dom.blank).forEach((cell) => {
        cell.innerHTML = dom.blank;
      });
      this.moveCaret();
    }
    /** Remove the content of the selected cells (command). */
    empty() {
      this.editor.beforeCommand();
      this.blank();
      this.editor.afterCommand();
    }
    /** The length of the text that replace() removes. */
    getTextLength() {
      return this.isActive() ? this.cells.reduce((sum2, cell) => sum2 + cell.textContent.length, 0) : 0;
    }
    /** Make room for the input that follows, which is undone together with this. */
    replace() {
      if (this.isActive()) {
        this.editor.history.openStep();
        this.blank();
        this.clear();
      }
    }
    copy(event) {
      var _a;
      const data = (_a = event.originalEvent) == null ? void 0 : _a.clipboardData;
      if (!data || !this.isActive() || event.isDefaultPrevented()) {
        return;
      }
      const rows = /* @__PURE__ */ new Map();
      this.cells.forEach((cell) => {
        const row = cell.parentNode;
        rows.set(row, (rows.get(row) || []).concat(cell.innerText.trim().replace(/\s*[\n\t]\s*/g, " ")));
      });
      data.setData("text/html", this.editor.table.copyCells(this.cells).outerHTML);
      data.setData("text/plain", Array.from(rows.values(), (texts) => texts.join("	")).join("\n"));
      event.preventDefault();
    }
    /** Let a command of the editor run in each of the selected cells. */
    extend(name, isInline2) {
      const editor2 = this.editor;
      const command = editor2[name];
      editor2[name] = (...args) => {
        if (!this.isActive()) {
          return command.apply(editor2, args);
        }
        this.runInCells(name, isInline2, () => command.apply(editor2, args));
      };
    }
    runInCells(name, isInline2, run) {
      const { editor: editor2 } = this;
      let cells = this.cells.filter((cell) => !isInline2 || !editor2.table.isBlank(cell));
      const toggle2 = TOGGLES[name];
      if (toggle2) {
        const rest = cells.filter((cell) => {
          this.selectContents(cell);
          return editor2.currentStyle()[toggle2[0]] !== toggle2[1];
        });
        cells = rest.length ? rest : cells;
      }
      const { beforeCommand, afterCommand } = editor2;
      let isPreventTrigger = cells.length > 0;
      this.moveCaret();
      editor2.beforeCommand();
      editor2.beforeCommand = () => {
      };
      editor2.afterCommand = (isPrevented) => {
        isPreventTrigger = isPreventTrigger && !!isPrevented;
      };
      try {
        cells.forEach((cell) => {
          this.selectContents(cell);
          run();
        });
      } finally {
        editor2.beforeCommand = beforeCommand;
        editor2.afterCommand = afterCommand;
      }
      this.moveCaret();
      editor2.afterCommand(isPreventTrigger);
    }
  }
  function isFormatting(node) {
    return node.nodeType === Node.COMMENT_NODE || dom.isText(node) && !node.data.trim();
  }
  function sibling(node, isForward) {
    let next2 = node;
    do {
      next2 = isForward ? next2.nextSibling : next2.previousSibling;
    } while (next2 && isFormatting(next2));
    return next2;
  }
  function edgeChild(node, isLast) {
    const child = isLast ? node.lastChild : node.firstChild;
    return child && isFormatting(child) ? sibling(child, !isLast) : child;
  }
  function edgeTable(node, isLast) {
    let child = edgeChild(node, isLast);
    while (child && !dom.isTable(child)) {
      child = edgeChild(child, isLast);
    }
    return child;
  }
  function listCells(table) {
    return Array.from(table.rows).flatMap((row) => Array.from(row.cells));
  }
  class TableCaret {
    constructor(context) {
      this.context = context;
      this.editable = context.layoutInfo.editable[0];
      this.para = null;
      this.onSelectionChange = this.dropPara.bind(this);
      this.events = {
        "summernote.keydown": (we, event) => this.handleKey(event),
        "summernote.mouseup": (we, event) => this.handleClick(event)
      };
    }
    get editor() {
      return this.context.modules.editor;
    }
    initialize() {
      document.addEventListener("selectionchange", this.onSelectionChange);
    }
    destroy() {
      document.removeEventListener("selectionchange", this.onSelectionChange);
    }
    dropPara() {
      const rng = range.create();
      if (!this.para || rng && this.para.contains(rng.sc)) {
        return;
      }
      if (dom.isEmpty(this.para)) {
        this.para.remove();
      }
      this.para = null;
    }
    handleKey(event) {
      var _a;
      const { keyCode } = event;
      const rng = range.create();
      if (event.isDefaultPrevented() || ((_a = event.originalEvent) == null ? void 0 : _a.isComposing) || event.shiftKey || event.ctrlKey || event.altKey || event.metaKey || !rng || !rng.isCollapsed() || !this.editable.contains(rng.sc)) {
        return;
      }
      if (keyCode === key.code.BACKSPACE) {
        this.enterTable(event, rng);
        return;
      }
      const cell = dom.ancestor(rng.sc, dom.isCell);
      if (!cell || !key.isMove(keyCode)) {
        return;
      }
      const isVertical = keyCode === key.code.UP || keyCode === key.code.DOWN;
      const isForward = isVertical ? keyCode === key.code.DOWN : keyCode === key.code.RIGHT === (getComputedStyle(cell).direction !== "rtl");
      const edge = this.findEdge(cell, isVertical, isForward);
      if (edge && (isVertical ? this.isInEdgeLine(rng, cell, isForward) : this.isAtEdge(rng, cell, isForward))) {
        event.preventDefault();
        this.leave(edge, isForward);
      }
    }
    /** Go below or above a table by a click on the empty part of the editable. */
    handleClick(event) {
      const rng = range.create();
      if (event.target !== this.editable || event.button !== 0 || this.context.isDisabled() || rng && !rng.isCollapsed()) {
        return;
      }
      const isForward = [true, false].find((isForward2) => {
        var _a;
        const rect = (_a = edgeTable(this.editable, isForward2)) == null ? void 0 : _a.getBoundingClientRect();
        return rect && (isForward2 ? event.clientY > rect.bottom : event.clientY < rect.top);
      });
      if (isForward !== void 0) {
        this.leave(edgeChild(this.editable, isForward), isForward);
      }
    }
    /**
     * Find the child of the editable around a table with nothing before or after
     * it. The given cell is at that end of the table.
     */
    findEdge(cell, isVertical, isForward) {
      let node = cell;
      while (node !== this.editable) {
        if (dom.isCell(node)) {
          const table = node.closest("table");
          const cells = listCells(table);
          const isLast = isVertical ? this.editor.table.isInEdgeRow(node, isForward) : node === (isForward ? lists.last(cells) : cells[0]);
          if (!isLast || !isForward && table.caption) {
            return null;
          }
          node = table;
        }
        if (sibling(node, isForward)) {
          return null;
        }
        if (node.parentNode === this.editable) {
          return node;
        }
        node = node.parentNode;
      }
      return null;
    }
    /** Whether the caret is in the first or last line of a cell. */
    isInEdgeLine(rng, cell, isForward) {
      if (dom.isEmpty(cell)) {
        return true;
      }
      const element = dom.isElement(rng.sc) ? rng.sc.childNodes[rng.so] || rng.sc : null;
      const caret = rng.getClientRects()[0] || (dom.isElement(element) ? element : rng.sc.parentElement).getBoundingClientRect();
      const content = range.create(cell, 0, cell, dom.nodeLength(cell)).nativeRange().getBoundingClientRect();
      const space = isForward ? content.bottom - caret.bottom : caret.top - content.top;
      return space < caret.height / 2;
    }
    /** Whether nothing but the <br> that holds a line open is between the caret and the end of a cell. */
    isAtEdge(rng, cell, isForward) {
      const point = rng.getStartPoint();
      if (!isForward) {
        return dom.isLeftEdgePointOf(point, cell);
      }
      if (dom.isRightEdgePointOf(point, cell)) {
        return true;
      }
      const next2 = dom.isText(point.node) && point.offset === point.node.length ? point.node.nextSibling : point.node.childNodes[point.offset];
      return dom.isBR(next2) && dom.isRightEdgePointOf({ node: next2.parentNode, offset: dom.position(next2) + 1 }, cell);
    }
    leave(edge, isForward) {
      this.editor.history.openStep();
      const para = $__default.default(dom.emptyPara)[0];
      this.editable.insertBefore(para, isForward ? edge.nextSibling : edge);
      this.para = para;
      this.editor.setLastRange(range.create(para, 0).select());
      para.scrollIntoView({ block: "nearest" });
    }
    /**
     * Backspace behind a table goes to its last cell, and removes only an empty
     * paragraph. Chromium and WebKit would move the text into the cell.
     */
    enterTable(event, rng) {
      let node = rng.sc;
      let previous = rng.so ? node.childNodes[rng.so - 1] || null : null;
      if (rng.so && !previous) {
        return;
      }
      while (!previous) {
        if (!dom.isPurePara(node) && !dom.isInline(node)) {
          return;
        }
        previous = sibling(node, false);
        node = previous ? node : node.parentNode;
      }
      const table = dom.isTable(previous) ? previous : edgeTable(previous, true);
      const cell = table && lists.last(listCells(table));
      if (!cell) {
        return;
      }
      event.preventDefault();
      const { editor: editor2 } = this;
      const isCommand = node !== this.para && dom.isPurePara(node) && editor2.table.isBlank(node);
      if (isCommand) {
        editor2.beforeCommand();
        node.remove();
      }
      editor2.setLastRange(editor2.table.createRangeAtEnd(cell).select());
      if (isCommand) {
        editor2.afterCommand();
      }
    }
  }
  $__default.default.summernote = $__default.default.extend($__default.default.summernote, {
    version,
    plugins: {},
    dom,
    range,
    lists,
    options: {
      langInfo: $__default.default.summernote.lang["en-US"],
      editing: true,
      modules: {
        "editor": Editor,
        "clipboard": Clipboard,
        "dropzone": Dropzone,
        "codeview": CodeView,
        "statusbar": Statusbar,
        "fullscreen": Fullscreen,
        "handle": Handle,
        // FIXME: HintPopover must be front of autolink
        //  - Script error about range when Enter key is pressed on hint popover
        "hintPopover": HintPopover,
        "autoLink": AutoLink,
        "autoSync": AutoSync,
        "autoReplace": AutoReplace,
        "placeholder": Placeholder,
        "buttons": Buttons,
        "toolbar": Toolbar,
        "linkDialog": LinkDialog,
        "linkPopover": LinkPopover,
        "imageDialog": ImageDialog,
        "imagePopover": ImagePopover,
        "tablePopover": TablePopover,
        "videoDialog": VideoDialog,
        "helpDialog": HelpDialog,
        "airPopover": AirPopover,
        // behind the modules whose popovers it shows, and that end a key or a click
        "cellSelection": CellSelection,
        "tableCaret": TableCaret
      },
      buttons: {},
      lang: "en-US",
      followingToolbar: false,
      toolbarPosition: "top",
      otherStaticBar: "",
      // toolbar
      codeviewKeepButton: false,
      toolbar: [
        ["style", ["style"]],
        ["font", ["bold", "underline", "clear"]],
        ["fontname", ["fontname"]],
        ["color", ["color"]],
        ["para", ["ul", "ol", "paragraph"]],
        ["table", ["table"]],
        ["insert", ["link", "picture", "video"]],
        ["view", ["fullscreen", "codeview", "help"]]
      ],
      // popover
      popatmouse: true,
      popover: {
        image: [
          ["resize", ["resizeFull", "resizeHalf", "resizeQuarter", "resizeNone"]],
          ["float", ["floatLeft", "floatRight", "floatNone"]],
          ["remove", ["removeMedia"]]
        ],
        link: [
          ["link", ["linkDialogShow", "unlink"]]
        ],
        table: [
          ["add", ["addRowDown", "addRowUp", "addColLeft", "addColRight"]],
          ["merge", ["mergeCells", "splitCell"]],
          ["delete", ["deleteRow", "deleteCol", "deleteTable"]]
        ],
        air: [
          ["color", ["color"]],
          ["font", ["bold", "underline", "clear"]],
          ["para", ["ul", "paragraph"]],
          ["table", ["table"]],
          ["insert", ["link", "picture"]],
          ["view", ["fullscreen", "codeview"]]
        ]
      },
      // link options
      linkAddNoReferrer: false,
      linkAddNoOpener: false,
      // air mode: inline editor
      airMode: false,
      overrideContextMenu: false,
      // TBD
      width: null,
      height: null,
      linkTargetBlank: true,
      focus: false,
      tabDisable: true,
      tabSize: 4,
      styleWithCSS: false,
      shortcuts: true,
      textareaAutoSync: true,
      tooltip: "auto",
      container: null,
      maxTextLength: 0,
      blockquoteBreakingLevel: 2,
      spellCheck: true,
      disableGrammar: false,
      placeholder: null,
      inheritPlaceholder: false,
      // TODO: need to be documented
      recordEveryKeystroke: false,
      historyLimit: 200,
      // TODO: need to be documented
      showDomainOnlyForAutolink: false,
      // TODO: need to be documented
      hintMode: "word",
      hintSelect: "after",
      hintDirection: "bottom",
      styleTags: ["p", "blockquote", "pre", "h1", "h2", "h3", "h4", "h5", "h6"],
      fontNames: [
        "Arial",
        "Arial Black",
        "Comic Sans MS",
        "Courier New",
        "Helvetica Neue",
        "Helvetica",
        "Impact",
        "Lucida Grande",
        "Tahoma",
        "Times New Roman",
        "Verdana"
      ],
      fontNamesIgnoreCheck: [],
      addDefaultFonts: true,
      fontSizes: ["8", "9", "10", "11", "12", "14", "18", "24", "36"],
      fontSizeUnits: ["px", "pt"],
      // pallete colors(n x n)
      colors: [
        ["#000000", "#424242", "#636363", "#9C9C94", "#CEC6CE", "#EFEFEF", "#F7F7F7", "#FFFFFF"],
        ["#FF0000", "#FF9C00", "#FFFF00", "#00FF00", "#00FFFF", "#0000FF", "#9C00FF", "#FF00FF"],
        ["#F7C6CE", "#FFE7CE", "#FFEFC6", "#D6EFD6", "#CEDEE7", "#CEE7F7", "#D6D6E7", "#E7D6DE"],
        ["#E79C9C", "#FFC69C", "#FFE79C", "#B5D6A5", "#A5C6CE", "#9CC6EF", "#B5A5D6", "#D6A5BD"],
        ["#E76363", "#F7AD6B", "#FFD663", "#94BD7B", "#73A5AD", "#6BADDE", "#8C7BC6", "#C67BA5"],
        ["#CE0000", "#E79439", "#EFC631", "#6BA54A", "#4A7B8C", "#3984C6", "#634AA5", "#A54A7B"],
        ["#9C0000", "#B56308", "#BD9400", "#397B21", "#104A5A", "#085294", "#311873", "#731842"],
        ["#630000", "#7B3900", "#846300", "#295218", "#083139", "#003163", "#21104A", "#4A1031"]
      ],
      // http://chir.ag/projects/name-that-color/
      colorsName: [
        ["Black", "Tundora", "Dove Gray", "Star Dust", "Pale Slate", "Gallery", "Alabaster", "White"],
        ["Red", "Orange Peel", "Yellow", "Green", "Cyan", "Blue", "Electric Violet", "Magenta"],
        ["Azalea", "Karry", "Egg White", "Zanah", "Botticelli", "Tropical Blue", "Mischka", "Twilight"],
        ["Tonys Pink", "Peach Orange", "Cream Brulee", "Sprout", "Casper", "Perano", "Cold Purple", "Careys Pink"],
        ["Mandy", "Rajah", "Dandelion", "Olivine", "Gulf Stream", "Viking", "Blue Marguerite", "Puce"],
        ["Guardsman Red", "Fire Bush", "Golden Dream", "Chelsea Cucumber", "Smalt Blue", "Boston Blue", "Butterfly Bush", "Cadillac"],
        ["Sangria", "Mai Tai", "Buddha Gold", "Forest Green", "Eden", "Venice Blue", "Meteorite", "Claret"],
        ["Rosewood", "Cinnamon", "Olive", "Parsley", "Tiber", "Midnight Blue", "Valentino", "Loulou"]
      ],
      colorButton: {
        foreColor: "#000000",
        backColor: "#FFFF00"
      },
      lineHeights: ["1.0", "1.2", "1.4", "1.5", "1.6", "1.8", "2.0", "3.0"],
      tableClassName: "table table-bordered",
      insertTableMaxSize: {
        col: 10,
        row: 10
      },
      // By default, dialogs are attached in container.
      dialogsInBody: false,
      dialogsFade: false,
      maximumImageFileSize: null,
      acceptImageFileTypes: "image/*",
      allowClipboardImagePasting: true,
      cleanPaste: true,
      callbacks: {
        onBeforeCommand: null,
        onBlur: null,
        onBlurCodeview: null,
        onChange: null,
        onChangeCodeview: null,
        onDialogShown: null,
        onEnter: null,
        onFocus: null,
        onImageLinkInsert: null,
        onImageUpload: null,
        onImageUploadError: null,
        onInit: null,
        onKeydown: null,
        onKeyup: null,
        onMousedown: null,
        onMouseup: null,
        onPaste: null,
        onScroll: null
      },
      codemirror: {
        mode: "text/html",
        htmlMode: true,
        lineNumbers: true
      },
      codeviewFilter: true,
      codeviewFilterRegex: /<\/*(?:applet|b(?:ase|gsound|link)|embed|frame(?:set)?|ilayer|l(?:ayer|ink)|meta|object|s(?:cript|tyle)|t(?:itle|extarea)|xml)[^>]*?>/gi,
      codeviewIframeFilter: true,
      codeviewIframeWhitelistSrc: [],
      codeviewIframeWhitelistSrcBase: [
        "www.youtube.com",
        "www.youtube-nocookie.com",
        "www.facebook.com",
        "vine.co",
        "instagram.com",
        "player.vimeo.com",
        "www.dailymotion.com",
        "player.youku.com",
        "jumpingbean.tv",
        "v.qq.com"
      ],
      keyMap: {
        pc: {
          "ESC": "escape",
          "ENTER": "insertParagraph",
          "CTRL+Z": "undo",
          "CTRL+Y": "redo",
          "TAB": "tab",
          "SHIFT+TAB": "untab",
          "CTRL+B": "bold",
          "CTRL+I": "italic",
          "CTRL+U": "underline",
          "CTRL+SHIFT+S": "strikethrough",
          "CTRL+BACKSLASH": "removeFormat",
          "CTRL+SHIFT+L": "justifyLeft",
          "CTRL+SHIFT+E": "justifyCenter",
          "CTRL+SHIFT+R": "justifyRight",
          "CTRL+SHIFT+J": "justifyFull",
          "CTRL+SHIFT+NUM7": "insertUnorderedList",
          "CTRL+SHIFT+NUM8": "insertOrderedList",
          "CTRL+LEFTBRACKET": "outdent",
          "CTRL+RIGHTBRACKET": "indent",
          "CTRL+NUM0": "formatPara",
          "CTRL+NUM1": "formatH1",
          "CTRL+NUM2": "formatH2",
          "CTRL+NUM3": "formatH3",
          "CTRL+NUM4": "formatH4",
          "CTRL+NUM5": "formatH5",
          "CTRL+NUM6": "formatH6",
          "CTRL+ENTER": "insertHorizontalRule",
          "CTRL+K": "linkDialog.show"
        },
        mac: {
          "ESC": "escape",
          "ENTER": "insertParagraph",
          "CMD+Z": "undo",
          "CMD+SHIFT+Z": "redo",
          "TAB": "tab",
          "SHIFT+TAB": "untab",
          "CMD+B": "bold",
          "CMD+I": "italic",
          "CMD+U": "underline",
          "CMD+SHIFT+S": "strikethrough",
          "CMD+BACKSLASH": "removeFormat",
          "CMD+SHIFT+L": "justifyLeft",
          "CMD+SHIFT+E": "justifyCenter",
          "CMD+SHIFT+R": "justifyRight",
          "CMD+SHIFT+J": "justifyFull",
          "CMD+SHIFT+NUM7": "insertUnorderedList",
          "CMD+SHIFT+NUM8": "insertOrderedList",
          "CMD+LEFTBRACKET": "outdent",
          "CMD+RIGHTBRACKET": "indent",
          "CMD+NUM0": "formatPara",
          "CMD+NUM1": "formatH1",
          "CMD+NUM2": "formatH2",
          "CMD+NUM3": "formatH3",
          "CMD+NUM4": "formatH4",
          "CMD+NUM5": "formatH5",
          "CMD+NUM6": "formatH6",
          "CMD+ENTER": "insertHorizontalRule",
          "CMD+K": "linkDialog.show"
        }
      },
      icons: {
        "align": "note-icon-align",
        "alignCenter": "note-icon-align-center",
        "alignJustify": "note-icon-align-justify",
        "alignLeft": "note-icon-align-left",
        "alignRight": "note-icon-align-right",
        "rowBelow": "note-icon-row-below",
        "colBefore": "note-icon-col-before",
        "colAfter": "note-icon-col-after",
        "rowAbove": "note-icon-row-above",
        "rowRemove": "note-icon-row-remove",
        "colRemove": "note-icon-col-remove",
        "mergeCells": "note-icon-merge-cells",
        "splitCell": "note-icon-split-cell",
        "indent": "note-icon-align-indent",
        "outdent": "note-icon-align-outdent",
        "arrowsAlt": "note-icon-arrows-alt",
        "bold": "note-icon-bold",
        "caret": "note-icon-caret",
        "circle": "note-icon-circle",
        "close": "note-icon-close",
        "code": "note-icon-code",
        "eraser": "note-icon-eraser",
        "floatLeft": "note-icon-float-left",
        "floatRight": "note-icon-float-right",
        "font": "note-icon-font",
        "frame": "note-icon-frame",
        "italic": "note-icon-italic",
        "link": "note-icon-link",
        "unlink": "note-icon-chain-broken",
        "magic": "note-icon-magic",
        "menuCheck": "note-icon-menu-check",
        "minus": "note-icon-minus",
        "orderedlist": "note-icon-orderedlist",
        "pencil": "note-icon-pencil",
        "picture": "note-icon-picture",
        "question": "note-icon-question",
        "redo": "note-icon-redo",
        "rollback": "note-icon-rollback",
        "square": "note-icon-square",
        "strikethrough": "note-icon-strikethrough",
        "subscript": "note-icon-subscript",
        "superscript": "note-icon-superscript",
        "table": "note-icon-table",
        "textHeight": "note-icon-text-height",
        "trash": "note-icon-trash",
        "underline": "note-icon-underline",
        "undo": "note-icon-undo",
        "unorderedlist": "note-icon-unorderedlist",
        "video": "note-icon-video"
      }
    }
  });
  class Renderer {
    constructor(markup, children, options, callback) {
      this.markup = markup;
      this.children = children;
      this.options = options;
      this.callback = callback;
    }
    render($parent) {
      const $node = $__default.default(this.markup);
      if (this.options && this.options.contents) {
        $node.html(this.options.contents);
      }
      if (this.options && this.options.className) {
        $node.addClass(this.options.className);
      }
      if (this.options && this.options.data) {
        $__default.default.each(this.options.data, (k, v) => {
          $node.attr("data-" + k, v);
        });
      }
      if (this.options && this.options.click) {
        $node.on("click", this.options.click);
      }
      if (this.children) {
        const $container = $node.find(".note-children-container");
        this.children.forEach((child) => {
          child.render($container.length ? $container : $node);
        });
      }
      if (this.callback) {
        this.callback($node, this.options);
      }
      if (this.options && this.options.callback) {
        this.options.callback($node);
      }
      if ($parent) {
        $parent.append($node);
      }
      return $node;
    }
  }
  const renderer = {
    create: (markup, callback) => {
      return function() {
        const options = typeof arguments[1] === "object" ? arguments[1] : arguments[0];
        let children = Array.isArray(arguments[0]) ? arguments[0] : [];
        if (options && options.children) {
          children = options.children;
        }
        return new Renderer(markup, children, options, callback);
      };
    }
  };
  const editor = renderer.create('<div class="note-editor note-frame panel panel-default"></div>');
  const toolbar = renderer.create('<div class="panel-heading note-toolbar" role="toolbar"></div>');
  const editingArea = renderer.create('<div class="note-editing-area"></div>');
  const codable = renderer.create('<textarea class="note-codable" aria-multiline="true"></textarea>');
  const editable = renderer.create('<div class="note-editable" contentEditable="true" role="textbox" aria-multiline="true"></div>');
  const statusbar = renderer.create([
    '<output class="note-status-output" role="status" aria-live="polite"></output>',
    '<div class="note-statusbar" role="status">',
    '<div class="note-resizebar" aria-label="Resize">',
    '<div class="note-icon-bar"></div>',
    '<div class="note-icon-bar"></div>',
    '<div class="note-icon-bar"></div>',
    "</div>",
    "</div>"
  ].join(""));
  const airEditor = renderer.create('<div class="note-editor note-airframe"></div>');
  const airEditable = renderer.create([
    '<div class="note-editable" contentEditable="true" role="textbox" aria-multiline="true"></div>',
    '<output class="note-status-output" role="status" aria-live="polite"></output>'
  ].join(""));
  const buttonGroup = renderer.create('<div class="note-btn-group btn-group"></div>');
  const dropdown = renderer.create('<ul class="note-dropdown-menu dropdown-menu"></ul>', function($node, options) {
    const markup = Array.isArray(options.items) ? options.items.map(function(item) {
      const value2 = typeof item === "string" ? item : item.value || "";
      const content = options.template ? options.template(item) : item;
      const option = typeof item === "object" ? item.option : void 0;
      const dataValue = 'data-value="' + value2 + '"';
      const dataOption = option !== void 0 ? ' data-option="' + option + '"' : "";
      return '<li aria-label="' + value2 + '"><a href="#" ' + (dataValue + dataOption) + ">" + content + "</a></li>";
    }).join("") : options.items;
    $node.html(markup).attr({ "aria-label": options.title });
    if (options && options.codeviewKeepButton) {
      $node.addClass("note-codeview-keep");
    }
  });
  const dropdownButtonContents = function(contents2, options) {
    return contents2 + " " + icon(options.icons.caret, "span");
  };
  const dropdownCheck = renderer.create('<ul class="note-dropdown-menu dropdown-menu note-check"></ul>', function($node, options) {
    const markup = Array.isArray(options.items) ? options.items.map(function(item) {
      const value2 = typeof item === "string" ? item : item.value || "";
      const content = options.template ? options.template(item) : item;
      return '<li aria-label="' + value2 + '"><a href="#" data-value="' + value2 + '">' + icon(options.checkClassName) + " " + content + "</a></li>";
    }).join("") : options.items;
    $node.html(markup).attr({ "aria-label": options.title });
    if (options && options.codeviewKeepButton) {
      $node.addClass("note-codeview-keep");
    }
  });
  const dialog = renderer.create('<div class="modal note-modal" aria-hidden="false" tabindex="-1" role="dialog"></div>', function($node, options) {
    var _a, _b, _c;
    if (options.fade) {
      $node.addClass("fade");
    }
    $node.attr({
      "aria-label": options.title
    });
    const closeLabel = (_c = (_b = (_a = options.lang) == null ? void 0 : _a.modal) == null ? void 0 : _b.close) != null ? _c : "Close";
    $node.html([
      '<div class="modal-dialog">',
      '<div class="modal-content">',
      options.title ? '<div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-label="' + closeLabel + '"><span aria-hidden="true">&times;</span></button><h4 class="modal-title">' + options.title + "</h4></div>" : "",
      '<div class="modal-body">' + options.body + "</div>",
      options.footer ? '<div class="modal-footer">' + options.footer + "</div>" : "",
      "</div>",
      "</div>"
    ].join(""));
  });
  const popover = renderer.create([
    '<div class="note-popover popover in">',
    '<div class="arrow"></div>',
    '<div class="popover-content note-children-container"></div>',
    "</div>"
  ].join(""), function($node, options) {
    const direction = typeof options.direction !== "undefined" ? options.direction : "bottom";
    $node.addClass(direction);
    if (options.hideArrow) {
      $node.find(".arrow").hide();
    }
  });
  const checkbox = renderer.create('<div class="checkbox"></div>', function($node, options) {
    $node.html([
      "<label" + (options.id ? ' for="note-' + options.id + '"' : "") + ">",
      '<input type="checkbox"' + (options.id ? ' id="note-' + options.id + '"' : ""),
      options.checked ? " checked" : "",
      ' aria-checked="' + (options.checked ? "true" : "false") + '"/>',
      options.text ? options.text : "",
      "</label>"
    ].join(""));
  });
  const icon = function(iconClassName, tagName) {
    if (iconClassName.match(/^</)) {
      return iconClassName;
    }
    tagName = tagName || "i";
    return "<" + tagName + ' class="' + iconClassName + '"></' + tagName + ">";
  };
  const ui = function(editorOptions) {
    return {
      editor,
      toolbar,
      editingArea,
      codable,
      editable,
      statusbar,
      airEditor,
      airEditable,
      buttonGroup,
      dropdown,
      dropdownButtonContents,
      dropdownCheck,
      dialog,
      popover,
      checkbox,
      icon,
      options: editorOptions,
      palette: function($node, options) {
        return renderer.create('<div class="note-color-palette"></div>', function($node2, options2) {
          const contents2 = [];
          for (let row = 0, rowSize = options2.colors.length; row < rowSize; row++) {
            const eventName = options2.eventName;
            const colors = options2.colors[row];
            const colorsName = options2.colorsName[row];
            const buttons = [];
            for (let col = 0, colSize = colors.length; col < colSize; col++) {
              const color = colors[col];
              const colorName = colorsName[col];
              buttons.push([
                '<button type="button" class="note-color-btn"',
                'style="background-color:',
                color,
                '" ',
                'data-event="',
                eventName,
                '" ',
                'data-value="',
                color,
                '" ',
                'title="',
                colorName,
                '" ',
                'aria-label="',
                colorName,
                '" ',
                'data-toggle="button" tabindex="-1"></button>'
              ].join(""));
            }
            contents2.push('<div class="note-color-row">' + buttons.join("") + "</div>");
          }
          $node2.html(contents2.join(""));
          if (options2.tooltip) {
            var tooltipOptions = {
              container: options2.container || editorOptions.container,
              trigger: "hover",
              placement: "bottom"
            };
            $node2.tooltip(__spreadValues({
              selector: ".note-color-btn"
            }, tooltipOptions));
          }
        })($node, options);
      },
      button: function($node, options) {
        return renderer.create('<button type="button" class="note-btn btn btn-default btn-sm" tabindex="-1"></button>', function($node2, options2) {
          if (options2 && options2.tooltip) {
            $node2.attr({
              title: options2.tooltip,
              "aria-label": options2.tooltip
            }).tooltip({
              container: options2.container || editorOptions.container,
              trigger: "hover",
              placement: "bottom"
            }).on("click", (e) => {
              $__default.default(e.currentTarget).tooltip("hide");
            });
          }
          if (options2 && (options2.codeviewButton || options2.codeviewKeepButton)) {
            $node2.addClass("note-codeview-keep");
          }
        })($node, options);
      },
      toggleBtn: function($btn, isEnable) {
        $btn.toggleClass("disabled", !isEnable);
        $btn.attr("disabled", !isEnable);
      },
      toggleBtnActive: function($btn, isActive) {
        $btn.toggleClass("active", isActive);
      },
      onDialogShown: function($dialog, handler) {
        $dialog.one("shown.bs.modal", handler);
      },
      onDialogHidden: function($dialog, handler) {
        $dialog.one("hidden.bs.modal", handler);
      },
      showDialog: function($dialog) {
        $dialog.modal("show");
      },
      hideDialog: function($dialog) {
        $dialog.modal("hide");
      },
      createLayout: function($note) {
        const $editor = (editorOptions.airMode ? airEditor([
          editingArea([
            codable(),
            airEditable()
          ])
        ]) : editorOptions.toolbarPosition === "bottom" ? editor([
          editingArea([
            codable(),
            editable()
          ]),
          toolbar(),
          statusbar()
        ]) : editor([
          toolbar(),
          editingArea([
            codable(),
            editable()
          ]),
          statusbar()
        ])).render();
        $editor.insertAfter($note);
        return {
          note: $note,
          editor: $editor,
          toolbar: $editor.find(".note-toolbar"),
          editingArea: $editor.find(".note-editing-area"),
          editable: $editor.find(".note-editable"),
          codable: $editor.find(".note-codable"),
          statusbar: $editor.find(".note-statusbar")
        };
      },
      removeLayout: function($note, layoutInfo) {
        $note.html(layoutInfo.editable.html());
        layoutInfo.editor.remove();
        $note.show();
      }
    };
  };
  $__default.default.summernote = $__default.default.extend($__default.default.summernote, {
    ui_template: ui,
    interface: "bs3"
  });
}));
//# sourceMappingURL=summernote.js.map
