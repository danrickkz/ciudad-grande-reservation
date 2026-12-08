// node_modules/.pnpm/@lit+reactive-element@2.1.2/node_modules/@lit/reactive-element/css-tag.js
var e = globalThis, t = e.ShadowRoot && (e.ShadyCSS === void 0 || e.ShadyCSS.nativeShadow) && "adoptedStyleSheets" in Document.prototype && "replace" in CSSStyleSheet.prototype, n = Symbol(), r = /* @__PURE__ */ new WeakMap(), i = class {
	constructor(e, t, r) {
		if (this._$cssResult$ = !0, r !== n) throw Error("CSSResult is not constructable. Use `unsafeCSS` or `css` instead.");
		this.cssText = e, this.t = t;
	}
	get styleSheet() {
		let e = this.o, n = this.t;
		if (t && e === void 0) {
			let t = n !== void 0 && n.length === 1;
			t && (e = r.get(n)), e === void 0 && ((this.o = e = new CSSStyleSheet()).replaceSync(this.cssText), t && r.set(n, e));
		}
		return e;
	}
	toString() {
		return this.cssText;
	}
}, a = (e) => new i(typeof e == "string" ? e : e + "", void 0, n), o = (e, ...t) => new i(e.length === 1 ? e[0] : t.reduce((t, n, r) => t + ((e) => {
	if (!0 === e._$cssResult$) return e.cssText;
	if (typeof e == "number") return e;
	throw Error("Value passed to 'css' function must be a 'css' function result: " + e + ". Use 'unsafeCSS' to pass non-literal values, but take care to ensure page security.");
})(n) + e[r + 1], e[0]), e, n), s = (n, r) => {
	if (t) n.adoptedStyleSheets = r.map((e) => e instanceof CSSStyleSheet ? e : e.styleSheet);
	else for (let t of r) {
		let r = document.createElement("style"), i = e.litNonce;
		i !== void 0 && r.setAttribute("nonce", i), r.textContent = t.cssText, n.appendChild(r);
	}
}, c = t ? (e) => e : (e) => e instanceof CSSStyleSheet ? ((e) => {
	let t = "";
	for (let n of e.cssRules) t += n.cssText;
	return a(t);
})(e) : e, { is: l, defineProperty: u, getOwnPropertyDescriptor: d, getOwnPropertyNames: f, getOwnPropertySymbols: p, getPrototypeOf: m } = Object, h = globalThis, g = h.trustedTypes, _ = g ? g.emptyScript : "", v = h.reactiveElementPolyfillSupport, y = (e, t) => e, b = {
	toAttribute(e, t) {
		switch (t) {
			case Boolean:
				e = e ? _ : null;
				break;
			case Object:
			case Array: e = e == null ? e : JSON.stringify(e);
		}
		return e;
	},
	fromAttribute(e, t) {
		let n = e;
		switch (t) {
			case Boolean:
				n = e !== null;
				break;
			case Number:
				n = e === null ? null : Number(e);
				break;
			case Object:
			case Array: try {
				n = JSON.parse(e);
			} catch {
				n = null;
			}
		}
		return n;
	}
}, x = (e, t) => !l(e, t), ee = {
	attribute: !0,
	type: String,
	converter: b,
	reflect: !1,
	useDefault: !1,
	hasChanged: x
};
Symbol.metadata ??= Symbol("metadata"), h.litPropertyMetadata ??= /* @__PURE__ */ new WeakMap();
var S = class extends HTMLElement {
	static addInitializer(e) {
		this._$Ei(), (this.l ??= []).push(e);
	}
	static get observedAttributes() {
		return this.finalize(), this._$Eh && [...this._$Eh.keys()];
	}
	static createProperty(e, t = ee) {
		if (t.state && (t.attribute = !1), this._$Ei(), this.prototype.hasOwnProperty(e) && ((t = Object.create(t)).wrapped = !0), this.elementProperties.set(e, t), !t.noAccessor) {
			let n = Symbol(), r = this.getPropertyDescriptor(e, n, t);
			r !== void 0 && u(this.prototype, e, r);
		}
	}
	static getPropertyDescriptor(e, t, n) {
		let { get: r, set: i } = d(this.prototype, e) ?? {
			get() {
				return this[t];
			},
			set(e) {
				this[t] = e;
			}
		};
		return {
			get: r,
			set(t) {
				let a = r?.call(this);
				i?.call(this, t), this.requestUpdate(e, a, n);
			},
			configurable: !0,
			enumerable: !0
		};
	}
	static getPropertyOptions(e) {
		return this.elementProperties.get(e) ?? ee;
	}
	static _$Ei() {
		if (this.hasOwnProperty(y("elementProperties"))) return;
		let e = m(this);
		e.finalize(), e.l !== void 0 && (this.l = [...e.l]), this.elementProperties = new Map(e.elementProperties);
	}
	static finalize() {
		if (this.hasOwnProperty(y("finalized"))) return;
		if (this.finalized = !0, this._$Ei(), this.hasOwnProperty(y("properties"))) {
			let e = this.properties, t = [...f(e), ...p(e)];
			for (let n of t) this.createProperty(n, e[n]);
		}
		let e = this[Symbol.metadata];
		if (e !== null) {
			let t = litPropertyMetadata.get(e);
			if (t !== void 0) for (let [e, n] of t) this.elementProperties.set(e, n);
		}
		this._$Eh = /* @__PURE__ */ new Map();
		for (let [e, t] of this.elementProperties) {
			let n = this._$Eu(e, t);
			n !== void 0 && this._$Eh.set(n, e);
		}
		this.elementStyles = this.finalizeStyles(this.styles);
	}
	static finalizeStyles(e) {
		let t = [];
		if (Array.isArray(e)) {
			let n = new Set(e.flat(1 / 0).reverse());
			for (let e of n) t.unshift(c(e));
		} else e !== void 0 && t.push(c(e));
		return t;
	}
	static _$Eu(e, t) {
		let n = t.attribute;
		return !1 === n ? void 0 : typeof n == "string" ? n : typeof e == "string" ? e.toLowerCase() : void 0;
	}
	constructor() {
		super(), this._$Ep = void 0, this.isUpdatePending = !1, this.hasUpdated = !1, this._$Em = null, this._$Ev();
	}
	_$Ev() {
		this._$ES = new Promise((e) => this.enableUpdating = e), this._$AL = /* @__PURE__ */ new Map(), this._$E_(), this.requestUpdate(), this.constructor.l?.forEach((e) => e(this));
	}
	addController(e) {
		(this._$EO ??= /* @__PURE__ */ new Set()).add(e), this.renderRoot !== void 0 && this.isConnected && e.hostConnected?.();
	}
	removeController(e) {
		this._$EO?.delete(e);
	}
	_$E_() {
		let e = /* @__PURE__ */ new Map(), t = this.constructor.elementProperties;
		for (let n of t.keys()) this.hasOwnProperty(n) && (e.set(n, this[n]), delete this[n]);
		e.size > 0 && (this._$Ep = e);
	}
	createRenderRoot() {
		let e = this.shadowRoot ?? this.attachShadow(this.constructor.shadowRootOptions);
		return s(e, this.constructor.elementStyles), e;
	}
	connectedCallback() {
		this.renderRoot ??= this.createRenderRoot(), this.enableUpdating(!0), this._$EO?.forEach((e) => e.hostConnected?.());
	}
	enableUpdating(e) {}
	disconnectedCallback() {
		this._$EO?.forEach((e) => e.hostDisconnected?.());
	}
	attributeChangedCallback(e, t, n) {
		this._$AK(e, n);
	}
	_$ET(e, t) {
		let n = this.constructor.elementProperties.get(e), r = this.constructor._$Eu(e, n);
		if (r !== void 0 && !0 === n.reflect) {
			let i = (n.converter?.toAttribute === void 0 ? b : n.converter).toAttribute(t, n.type);
			this._$Em = e, i == null ? this.removeAttribute(r) : this.setAttribute(r, i), this._$Em = null;
		}
	}
	_$AK(e, t) {
		let n = this.constructor, r = n._$Eh.get(e);
		if (r !== void 0 && this._$Em !== r) {
			let e = n.getPropertyOptions(r), i = typeof e.converter == "function" ? { fromAttribute: e.converter } : e.converter?.fromAttribute === void 0 ? b : e.converter;
			this._$Em = r;
			let a = i.fromAttribute(t, e.type);
			this[r] = a ?? this._$Ej?.get(r) ?? a, this._$Em = null;
		}
	}
	requestUpdate(e, t, n, r = !1, i) {
		if (e !== void 0) {
			let a = this.constructor;
			if (!1 === r && (i = this[e]), n ??= a.getPropertyOptions(e), !((n.hasChanged ?? x)(i, t) || n.useDefault && n.reflect && i === this._$Ej?.get(e) && !this.hasAttribute(a._$Eu(e, n)))) return;
			this.C(e, t, n);
		}
		!1 === this.isUpdatePending && (this._$ES = this._$EP());
	}
	C(e, t, { useDefault: n, reflect: r, wrapped: i }, a) {
		n && !(this._$Ej ??= /* @__PURE__ */ new Map()).has(e) && (this._$Ej.set(e, a ?? t ?? this[e]), !0 !== i || a !== void 0) || (this._$AL.has(e) || (this.hasUpdated || n || (t = void 0), this._$AL.set(e, t)), !0 === r && this._$Em !== e && (this._$Eq ??= /* @__PURE__ */ new Set()).add(e));
	}
	async _$EP() {
		this.isUpdatePending = !0;
		try {
			await this._$ES;
		} catch (e) {
			Promise.reject(e);
		}
		let e = this.scheduleUpdate();
		return e != null && await e, !this.isUpdatePending;
	}
	scheduleUpdate() {
		return this.performUpdate();
	}
	performUpdate() {
		if (!this.isUpdatePending) return;
		if (!this.hasUpdated) {
			if (this.renderRoot ??= this.createRenderRoot(), this._$Ep) {
				for (let [e, t] of this._$Ep) this[e] = t;
				this._$Ep = void 0;
			}
			let e = this.constructor.elementProperties;
			if (e.size > 0) for (let [t, n] of e) {
				let { wrapped: e } = n, r = this[t];
				!0 !== e || this._$AL.has(t) || r === void 0 || this.C(t, void 0, n, r);
			}
		}
		let e = !1, t = this._$AL;
		try {
			e = this.shouldUpdate(t), e ? (this.willUpdate(t), this._$EO?.forEach((e) => e.hostUpdate?.()), this.update(t)) : this._$EM();
		} catch (t) {
			throw e = !1, this._$EM(), t;
		}
		e && this._$AE(t);
	}
	willUpdate(e) {}
	_$AE(e) {
		this._$EO?.forEach((e) => e.hostUpdated?.()), this.hasUpdated || (this.hasUpdated = !0, this.firstUpdated(e)), this.updated(e);
	}
	_$EM() {
		this._$AL = /* @__PURE__ */ new Map(), this.isUpdatePending = !1;
	}
	get updateComplete() {
		return this.getUpdateComplete();
	}
	getUpdateComplete() {
		return this._$ES;
	}
	shouldUpdate(e) {
		return !0;
	}
	update(e) {
		this._$Eq &&= this._$Eq.forEach((e) => this._$ET(e, this[e])), this._$EM();
	}
	updated(e) {}
	firstUpdated(e) {}
};
S.elementStyles = [], S.shadowRootOptions = { mode: "open" }, S[y("elementProperties")] = /* @__PURE__ */ new Map(), S[y("finalized")] = /* @__PURE__ */ new Map(), v?.({ ReactiveElement: S }), (h.reactiveElementVersions ??= []).push("2.1.2");
// node_modules/.pnpm/lit-html@3.3.3/node_modules/lit-html/lit-html.js
var C = globalThis, te = (e) => e, ne = C.trustedTypes, re = ne ? ne.createPolicy("lit-html", { createHTML: (e) => e }) : void 0, ie = "$lit$", w = `lit$${Math.random().toFixed(9).slice(2)}$`, ae = "?" + w, oe = `<${ae}>`, T = document, E = () => T.createComment(""), D = (e) => e === null || typeof e != "object" && typeof e != "function", se = Array.isArray, ce = (e) => se(e) || typeof e?.[Symbol.iterator] == "function", le = "[ 	\n\f\r]", O = /<(?:(!--|\/[^a-zA-Z])|(\/?[a-zA-Z][^>\s]*)|(\/?$))/g, ue = /-->/g, de = />/g, k = RegExp(`>|${le}(?:([^\\s"'>=/]+)(${le}*=${le}*(?:[^ \t\n\f\r"'\`<>=]|("|')|))|$)`, "g"), fe = /'/g, pe = /"/g, me = /^(?:script|style|textarea|title)$/i, he = (e) => (t, ...n) => ({
	_$litType$: e,
	strings: t,
	values: n
}), A = he(1), j = he(2), M = Symbol.for("lit-noChange"), N = Symbol.for("lit-nothing"), ge = /* @__PURE__ */ new WeakMap(), P = T.createTreeWalker(T, 129);
function _e(e, t) {
	if (!se(e) || !e.hasOwnProperty("raw")) throw Error("invalid template strings array");
	return re === void 0 ? t : re.createHTML(t);
}
var ve = (e, t) => {
	let n = e.length - 1, r = [], i, a = t === 2 ? "<svg>" : t === 3 ? "<math>" : "", o = O;
	for (let t = 0; t < n; t++) {
		let n = e[t], s, c, l = -1, u = 0;
		for (; u < n.length && (o.lastIndex = u, c = o.exec(n), c !== null);) u = o.lastIndex, o === O ? c[1] === "!--" ? o = ue : c[1] === void 0 ? c[2] === void 0 ? c[3] !== void 0 && (o = k) : (me.test(c[2]) && (i = RegExp("</" + c[2], "g")), o = k) : o = de : o === k ? c[0] === ">" ? (o = i ?? O, l = -1) : c[1] === void 0 ? l = -2 : (l = o.lastIndex - c[2].length, s = c[1], o = c[3] === void 0 ? k : c[3] === "\"" ? pe : fe) : o === pe || o === fe ? o = k : o === ue || o === de ? o = O : (o = k, i = void 0);
		let d = o === k && e[t + 1].startsWith("/>") ? " " : "";
		a += o === O ? n + oe : l >= 0 ? (r.push(s), n.slice(0, l) + ie + n.slice(l) + w + d) : n + w + (l === -2 ? t : d);
	}
	return [_e(e, a + (e[n] || "<?>") + (t === 2 ? "</svg>" : t === 3 ? "</math>" : "")), r];
}, ye = class e {
	constructor({ strings: t, _$litType$: n }, r) {
		let i;
		this.parts = [];
		let a = 0, o = 0, s = t.length - 1, c = this.parts, [l, u] = ve(t, n);
		if (this.el = e.createElement(l, r), P.currentNode = this.el.content, n === 2 || n === 3) {
			let e = this.el.content.firstChild;
			e.replaceWith(...e.childNodes);
		}
		for (; (i = P.nextNode()) !== null && c.length < s;) {
			if (i.nodeType === 1) {
				if (i.hasAttributes()) for (let e of i.getAttributeNames()) if (e.endsWith(ie)) {
					let t = u[o++], n = i.getAttribute(e).split(w), r = /([.?@])?(.*)/.exec(t);
					c.push({
						type: 1,
						index: a,
						name: r[2],
						strings: n,
						ctor: r[1] === "." ? Ce : r[1] === "?" ? we : r[1] === "@" ? Te : Se
					}), i.removeAttribute(e);
				} else e.startsWith(w) && (c.push({
					type: 6,
					index: a
				}), i.removeAttribute(e));
				if (me.test(i.tagName)) {
					let e = i.textContent.split(w), t = e.length - 1;
					if (t > 0) {
						i.textContent = ne ? ne.emptyScript : "";
						for (let n = 0; n < t; n++) i.append(e[n], E()), P.nextNode(), c.push({
							type: 2,
							index: ++a
						});
						i.append(e[t], E());
					}
				}
			} else if (i.nodeType === 8) {
				if (i.data === ae) c.push({
					type: 2,
					index: a
				});
				else {
					let e = -1;
					for (; (e = i.data.indexOf(w, e + 1)) !== -1;) c.push({
						type: 7,
						index: a
					}), e += w.length - 1;
				}
			}
			a++;
		}
	}
	static createElement(e, t) {
		let n = T.createElement("template");
		return n.innerHTML = e, n;
	}
};
function F(e, t, n = e, r) {
	if (t === M) return t;
	let i = r === void 0 ? n._$Cl : n._$Co?.[r], a = D(t) ? void 0 : t._$litDirective$;
	return i?.constructor !== a && (i?._$AO?.(!1), a === void 0 ? i = void 0 : (i = new a(e), i._$AT(e, n, r)), r === void 0 ? n._$Cl = i : (n._$Co ??= [])[r] = i), i !== void 0 && (t = F(e, i._$AS(e, t.values), i, r)), t;
}
var be = class {
	constructor(e, t) {
		this._$AV = [], this._$AN = void 0, this._$AD = e, this._$AM = t;
	}
	get parentNode() {
		return this._$AM.parentNode;
	}
	get _$AU() {
		return this._$AM._$AU;
	}
	u(e) {
		let { el: { content: t }, parts: n } = this._$AD, r = (e?.creationScope ?? T).importNode(t, !0);
		P.currentNode = r;
		let i = P.nextNode(), a = 0, o = 0, s = n[0];
		for (; s !== void 0;) {
			if (a === s.index) {
				let t;
				s.type === 2 ? t = new xe(i, i.nextSibling, this, e) : s.type === 1 ? t = new s.ctor(i, s.name, s.strings, this, e) : s.type === 6 && (t = new Ee(i, this, e)), this._$AV.push(t), s = n[++o];
			}
			a !== s?.index && (i = P.nextNode(), a++);
		}
		return P.currentNode = T, r;
	}
	p(e) {
		let t = 0;
		for (let n of this._$AV) n !== void 0 && (n.strings === void 0 ? n._$AI(e[t]) : (n._$AI(e, n, t), t += n.strings.length - 2)), t++;
	}
}, xe = class e {
	get _$AU() {
		return this._$AM?._$AU ?? this._$Cv;
	}
	constructor(e, t, n, r) {
		this.type = 2, this._$AH = N, this._$AN = void 0, this._$AA = e, this._$AB = t, this._$AM = n, this.options = r, this._$Cv = r?.isConnected ?? !0;
	}
	get parentNode() {
		let e = this._$AA.parentNode, t = this._$AM;
		return t !== void 0 && e?.nodeType === 11 && (e = t.parentNode), e;
	}
	get startNode() {
		return this._$AA;
	}
	get endNode() {
		return this._$AB;
	}
	_$AI(e, t = this) {
		e = F(this, e, t), D(e) ? e === N || e == null || e === "" ? (this._$AH !== N && this._$AR(), this._$AH = N) : e !== this._$AH && e !== M && this._(e) : e._$litType$ === void 0 ? e.nodeType === void 0 ? ce(e) ? this.k(e) : this._(e) : this.T(e) : this.$(e);
	}
	O(e) {
		return this._$AA.parentNode.insertBefore(e, this._$AB);
	}
	T(e) {
		this._$AH !== e && (this._$AR(), this._$AH = this.O(e));
	}
	_(e) {
		this._$AH !== N && D(this._$AH) ? this._$AA.nextSibling.data = e : this.T(T.createTextNode(e)), this._$AH = e;
	}
	$(e) {
		let { values: t, _$litType$: n } = e, r = typeof n == "number" ? this._$AC(e) : (n.el === void 0 && (n.el = ye.createElement(_e(n.h, n.h[0]), this.options)), n);
		if (this._$AH?._$AD === r) this._$AH.p(t);
		else {
			let e = new be(r, this), n = e.u(this.options);
			e.p(t), this.T(n), this._$AH = e;
		}
	}
	_$AC(e) {
		let t = ge.get(e.strings);
		return t === void 0 && ge.set(e.strings, t = new ye(e)), t;
	}
	k(t) {
		se(this._$AH) || (this._$AH = [], this._$AR());
		let n = this._$AH, r, i = 0;
		for (let a of t) i === n.length ? n.push(r = new e(this.O(E()), this.O(E()), this, this.options)) : r = n[i], r._$AI(a), i++;
		i < n.length && (this._$AR(r && r._$AB.nextSibling, i), n.length = i);
	}
	_$AR(e = this._$AA.nextSibling, t) {
		for (this._$AP?.(!1, !0, t); e !== this._$AB;) {
			let t = te(e).nextSibling;
			te(e).remove(), e = t;
		}
	}
	setConnected(e) {
		this._$AM === void 0 && (this._$Cv = e, this._$AP?.(e));
	}
}, Se = class {
	get tagName() {
		return this.element.tagName;
	}
	get _$AU() {
		return this._$AM._$AU;
	}
	constructor(e, t, n, r, i) {
		this.type = 1, this._$AH = N, this._$AN = void 0, this.element = e, this.name = t, this._$AM = r, this.options = i, n.length > 2 || n[0] !== "" || n[1] !== "" ? (this._$AH = Array(n.length - 1).fill(/* @__PURE__ */ new String()), this.strings = n) : this._$AH = N;
	}
	_$AI(e, t = this, n, r) {
		let i = this.strings, a = !1;
		if (i === void 0) e = F(this, e, t, 0), a = !D(e) || e !== this._$AH && e !== M, a && (this._$AH = e);
		else {
			let r = e, o, s;
			for (e = i[0], o = 0; o < i.length - 1; o++) s = F(this, r[n + o], t, o), s === M && (s = this._$AH[o]), a ||= !D(s) || s !== this._$AH[o], s === N ? e = N : e !== N && (e += (s ?? "") + i[o + 1]), this._$AH[o] = s;
		}
		a && !r && this.j(e);
	}
	j(e) {
		e === N ? this.element.removeAttribute(this.name) : this.element.setAttribute(this.name, e ?? "");
	}
}, Ce = class extends Se {
	constructor() {
		super(...arguments), this.type = 3;
	}
	j(e) {
		this.element[this.name] = e === N ? void 0 : e;
	}
}, we = class extends Se {
	constructor() {
		super(...arguments), this.type = 4;
	}
	j(e) {
		this.element.toggleAttribute(this.name, !!e && e !== N);
	}
}, Te = class extends Se {
	constructor(e, t, n, r, i) {
		super(e, t, n, r, i), this.type = 5;
	}
	_$AI(e, t = this) {
		if ((e = F(this, e, t, 0) ?? N) === M) return;
		let n = this._$AH, r = e === N && n !== N || e.capture !== n.capture || e.once !== n.once || e.passive !== n.passive, i = e !== N && (n === N || r);
		r && this.element.removeEventListener(this.name, this, n), i && this.element.addEventListener(this.name, this, e), this._$AH = e;
	}
	handleEvent(e) {
		typeof this._$AH == "function" ? this._$AH.call(this.options?.host ?? this.element, e) : this._$AH.handleEvent(e);
	}
}, Ee = class {
	constructor(e, t, n) {
		this.element = e, this.type = 6, this._$AN = void 0, this._$AM = t, this.options = n;
	}
	get _$AU() {
		return this._$AM._$AU;
	}
	_$AI(e) {
		F(this, e);
	}
}, De = {
	M: ie,
	P: w,
	A: ae,
	C: 1,
	L: ve,
	R: be,
	D: ce,
	V: F,
	I: xe,
	H: Se,
	N: we,
	U: Te,
	B: Ce,
	F: Ee
};
(0, C.litHtmlPolyfillSupport)?.(ye, xe), (C.litHtmlVersions ??= []).push("3.3.3");
var Oe = (e, t, n) => {
	let r = n?.renderBefore ?? t, i = r._$litPart$;
	if (i === void 0) {
		let e = n?.renderBefore ?? null;
		r._$litPart$ = i = new xe(t.insertBefore(E(), e), e, void 0, n ?? {});
	}
	return i._$AI(e), i;
}, ke = globalThis, Ae = class extends S {
	constructor() {
		super(...arguments), this.renderOptions = { host: this }, this._$Do = void 0;
	}
	createRenderRoot() {
		let e = super.createRenderRoot();
		return this.renderOptions.renderBefore ??= e.firstChild, e;
	}
	update(e) {
		let t = this.render();
		this.hasUpdated || (this.renderOptions.isConnected = this.isConnected), super.update(e), this._$Do = Oe(t, this.renderRoot, this.renderOptions);
	}
	connectedCallback() {
		super.connectedCallback(), this._$Do?.setConnected(!0);
	}
	disconnectedCallback() {
		super.disconnectedCallback(), this._$Do?.setConnected(!1);
	}
	render() {
		return M;
	}
};
Ae._$litElement$ = !0, Ae.finalized = !0, ke.litElementHydrateSupport?.({ LitElement: Ae }), (0, ke.litElementPolyfillSupport)?.({ LitElement: Ae }), (ke.litElementVersions ??= []).push("4.2.2");
// src/tw-element.js
var je = a("/*! tailwindcss v4.3.5 | MIT License | https://tailwindcss.com */\n@layer properties{@supports (((-webkit-hyphens:none)) and (not (margin-trim:block))) or ((-moz-orient:inline) and (not (color:rgb(from red r g b)))){*,:before,:after,::backdrop{--tw-border-spacing-x:0;--tw-border-spacing-y:0;--tw-translate-x:0;--tw-translate-y:0;--tw-translate-z:0;--tw-rotate-x:initial;--tw-rotate-y:initial;--tw-rotate-z:initial;--tw-skew-x:initial;--tw-skew-y:initial;--tw-border-style:solid;--tw-gradient-position:initial;--tw-gradient-from:#0000;--tw-gradient-via:#0000;--tw-gradient-to:#0000;--tw-gradient-stops:initial;--tw-gradient-via-stops:initial;--tw-gradient-from-position:0%;--tw-gradient-via-position:50%;--tw-gradient-to-position:100%;--tw-leading:initial;--tw-font-weight:initial;--tw-tracking:initial;--tw-ordinal:initial;--tw-slashed-zero:initial;--tw-numeric-figure:initial;--tw-numeric-spacing:initial;--tw-numeric-fraction:initial;--tw-shadow:0 0 #0000;--tw-shadow-color:initial;--tw-shadow-alpha:100%;--tw-inset-shadow:0 0 #0000;--tw-inset-shadow-color:initial;--tw-inset-shadow-alpha:100%;--tw-ring-color:initial;--tw-ring-shadow:0 0 #0000;--tw-inset-ring-color:initial;--tw-inset-ring-shadow:0 0 #0000;--tw-ring-inset:initial;--tw-ring-offset-width:0px;--tw-ring-offset-color:#fff;--tw-ring-offset-shadow:0 0 #0000;--tw-outline-style:solid;--tw-backdrop-blur:initial;--tw-backdrop-brightness:initial;--tw-backdrop-contrast:initial;--tw-backdrop-grayscale:initial;--tw-backdrop-hue-rotate:initial;--tw-backdrop-invert:initial;--tw-backdrop-opacity:initial;--tw-backdrop-saturate:initial;--tw-backdrop-sepia:initial;--tw-duration:initial;--tw-contain-size:initial;--tw-contain-layout:initial;--tw-contain-paint:initial;--tw-contain-style:initial}}}@layer theme{:root,:host{--font-sans:-apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, \"Helvetica Neue\", \"Noto Sans\", Arial, sans-serif, \"Apple Color Emoji\", \"Segoe UI Emoji\", \"Segoe UI Symbol\", \"Noto Color Emoji\";--font-mono:ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, \"Liberation Mono\", \"Courier New\", monospace;--color-slate-100:oklch(96.8% .007 247.896);--color-slate-200:oklch(92.9% .013 255.508);--color-slate-700:oklch(37.2% .044 257.287);--color-slate-800:oklch(27.9% .041 260.031);--color-slate-900:oklch(20.8% .042 265.755);--color-black:#000;--color-white:#fff;--spacing:var(--ui-spacing,.25rem);--container-md:28rem;--container-xl:36rem;--container-3xl:48rem;--text-xs:.75rem;--text-xs--line-height:calc(1 / .75);--text-sm:.875rem;--text-sm--line-height:calc(1.25 / .875);--text-base:1rem;--text-base--line-height:calc(1.5 / 1);--text-lg:1.125rem;--text-lg--line-height:calc(1.75 / 1.125);--text-xl:1.25rem;--text-xl--line-height:calc(1.75 / 1.25);--text-2xl:1.5rem;--text-2xl--line-height:calc(2 / 1.5);--text-3xl:1.875rem;--text-3xl--line-height:calc(2.25 / 1.875);--text-4xl:2.25rem;--text-4xl--line-height:calc(2.5 / 2.25);--text-5xl:3rem;--text-5xl--line-height:1;--text-7xl:4.5rem;--text-7xl--line-height:1;--font-weight-medium:500;--font-weight-semibold:600;--font-weight-bold:700;--font-weight-black:900;--tracking-tighter:-.05em;--tracking-tight:-.025em;--tracking-wide:.025em;--tracking-wider:.05em;--leading-relaxed:1.625;--radius-sm:.25rem;--animate-spin:spin 1s linear infinite;--default-transition-duration:.15s;--default-transition-timing-function:cubic-bezier(.4, 0, .2, 1);--default-font-family:var(--font-sans);--default-mono-font-family:var(--font-mono);--color-primary:var(--ui-primary,#047857);--color-primary-hover:var(--ui-primary-hover,#065f46);--color-border:var(--ui-border,#cbd5e1);--color-surface:var(--ui-surface,#fff);--color-text:var(--ui-text,#0f172a);--color-muted:var(--ui-muted,#64748b);--color-success:var(--ui-success,#16a34a);--color-warning:var(--ui-warning,#d97706);--color-danger:var(--ui-danger,#dc2626);--color-info:var(--ui-info,#0284c7);--radius-ui:var(--ui-radius,.375rem)}}@layer base{*,:after,:before,::backdrop{box-sizing:border-box;border:0 solid;margin:0;padding:0}::file-selector-button{box-sizing:border-box;border:0 solid;margin:0;padding:0}html,:host{-webkit-text-size-adjust:100%;tab-size:4;line-height:1.5;font-family:var(--default-font-family,-apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, \"Helvetica Neue\", \"Noto Sans\", Arial, sans-serif, \"Apple Color Emoji\", \"Segoe UI Emoji\", \"Segoe UI Symbol\", \"Noto Color Emoji\");font-feature-settings:var(--default-font-feature-settings,normal);font-variation-settings:var(--default-font-variation-settings,normal);-webkit-tap-highlight-color:transparent}hr{height:0;color:inherit;border-top-width:1px}abbr:where([title]){-webkit-text-decoration:underline dotted;text-decoration:underline dotted}h1,h2,h3,h4,h5,h6{font-size:inherit;font-weight:inherit}a{color:inherit;-webkit-text-decoration:inherit;-webkit-text-decoration:inherit;-webkit-text-decoration:inherit;-webkit-text-decoration:inherit;text-decoration:inherit}b,strong{font-weight:bolder}code,kbd,samp,pre{font-family:var(--default-mono-font-family,ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, \"Liberation Mono\", \"Courier New\", monospace);font-feature-settings:var(--default-mono-font-feature-settings,normal);font-variation-settings:var(--default-mono-font-variation-settings,normal);font-size:1em}small{font-size:80%}sub,sup{vertical-align:baseline;font-size:75%;line-height:0;position:relative}sub{bottom:-.25em}sup{top:-.5em}table{text-indent:0;border-color:inherit;border-collapse:collapse}:-moz-focusring:where(:not(iframe)){outline:auto}progress{vertical-align:baseline}summary{display:list-item}ol,ul,menu{list-style:none}img,svg,video,canvas,audio,iframe,embed,object{vertical-align:middle;display:block}img,video{max-width:100%;height:auto}button,input,select,optgroup,textarea{font:inherit;font-feature-settings:inherit;font-variation-settings:inherit;letter-spacing:inherit;color:inherit;opacity:1;background-color:#0000;border-radius:0}::file-selector-button{font:inherit;font-feature-settings:inherit;font-variation-settings:inherit;letter-spacing:inherit;color:inherit;opacity:1;background-color:#0000;border-radius:0}:where(select:is([multiple],[size])) optgroup{font-weight:bolder}:where(select:is([multiple],[size])) optgroup option{padding-inline-start:20px}::file-selector-button{margin-inline-end:4px}::placeholder{opacity:1}@supports (not ((-webkit-appearance:-apple-pay-button))) or (contain-intrinsic-size:1px){::placeholder{color:currentColor}@supports (color:color-mix(in lab, red, red)){::placeholder{color:color-mix(in oklab, currentcolor 50%, transparent)}}}textarea{resize:vertical}::-webkit-search-decoration{-webkit-appearance:none}::-webkit-date-and-time-value{min-height:1lh;text-align:inherit}::-webkit-datetime-edit{display:inline-flex}::-webkit-datetime-edit-fields-wrapper{padding:0}::-webkit-datetime-edit{padding-block:0}::-webkit-datetime-edit-year-field{padding-block:0}::-webkit-datetime-edit-month-field{padding-block:0}::-webkit-datetime-edit-day-field{padding-block:0}::-webkit-datetime-edit-hour-field{padding-block:0}::-webkit-datetime-edit-minute-field{padding-block:0}::-webkit-datetime-edit-second-field{padding-block:0}::-webkit-datetime-edit-millisecond-field{padding-block:0}::-webkit-datetime-edit-meridiem-field{padding-block:0}::-webkit-calendar-picker-indicator{line-height:1}:-moz-ui-invalid{box-shadow:none}button,input:where([type=button],[type=reset],[type=submit]){appearance:button}::file-selector-button{appearance:button}::-webkit-inner-spin-button{height:auto}::-webkit-outer-spin-button{height:auto}[hidden]:where(:not([hidden=until-found])){display:none!important}:host{font-family:inherit;line-height:inherit}:host([hidden]){display:none!important}}@layer components;@layer utilities{.\\@container{container-type:inline-size}.pointer-events-none{pointer-events:none}.sr-only{clip-path:inset(50%);white-space:nowrap;border-width:0;width:1px;height:1px;margin:-1px;padding:0;position:absolute;overflow:hidden}.absolute{position:absolute}.fixed{position:fixed}.relative{position:relative}.static{position:static}.sticky{position:sticky}.inset-0{inset:0}.inset-auto{inset:auto}.inset-x-0{inset-inline:0}.inset-x-3{inset-inline:calc(var(--spacing) * 3)}.inset-y-0{inset-block:0}.-top-1\\.5{top:calc(var(--spacing) * -1.5)}.-top-8{top:calc(var(--spacing) * -8)}.top-0{top:0}.top-0\\.5{top:calc(var(--spacing) * .5)}.top-4{top:calc(var(--spacing) * 4)}.-right-8{right:calc(var(--spacing) * -8)}.right-0{right:0}.right-2{right:calc(var(--spacing) * 2)}.right-3{right:calc(var(--spacing) * 3)}.right-4{right:calc(var(--spacing) * 4)}.-bottom-0\\.5{bottom:calc(var(--spacing) * -.5)}.-bottom-1\\.5{bottom:calc(var(--spacing) * -1.5)}.bottom-0{bottom:0}.bottom-3{bottom:calc(var(--spacing) * 3)}.-left-2{left:calc(var(--spacing) * -2)}.left-0{left:0}.left-0\\.5{left:calc(var(--spacing) * .5)}.isolate{isolation:isolate}.-z-10{z-index:calc(10 * -1)}.z-10{z-index:10}.z-20{z-index:20}.z-\\[1\\]{z-index:1}.col-span-2{grid-column:span 2/span 2}.container{width:100%}@media (width>=40rem){.container{max-width:40rem}}@media (width>=48rem){.container{max-width:48rem}}@media (width>=64rem){.container{max-width:64rem}}@media (width>=80rem){.container{max-width:80rem}}@media (width>=96rem){.container{max-width:96rem}}.m-0{margin:0}.m-1{margin:var(--spacing)}.m-auto{margin:auto}.mx-1{margin-inline:var(--spacing)}.mx-auto{margin-inline:auto}.mt-0\\.5{margin-top:calc(var(--spacing) * .5)}.mt-1{margin-top:var(--spacing)}.mt-1\\.5{margin-top:calc(var(--spacing) * 1.5)}.mt-2{margin-top:calc(var(--spacing) * 2)}.mt-6{margin-top:calc(var(--spacing) * 6)}.mt-px{margin-top:1px}.-mr-1{margin-right:calc(var(--spacing) * -1)}.mr-auto{margin-right:auto}.mb-0\\.5{margin-bottom:calc(var(--spacing) * .5)}.mb-1{margin-bottom:var(--spacing)}.mb-2{margin-bottom:calc(var(--spacing) * 2)}.mb-4{margin-bottom:calc(var(--spacing) * 4)}.mb-6{margin-bottom:calc(var(--spacing) * 6)}.-ml-2{margin-left:calc(var(--spacing) * -2)}.-ml-px{margin-left:-1px}.ml-1{margin-left:var(--spacing)}.ml-6{margin-left:calc(var(--spacing) * 6)}.ml-auto{margin-left:auto}.block{display:block}.flex{display:flex}.grid{display:grid}.hidden{display:none}.hidden\\!{display:none!important}.inline{display:inline}.inline-block{display:inline-block}.inline-flex{display:inline-flex}.table{display:table}.aspect-square{aspect-ratio:1}.size-2{width:calc(var(--spacing) * 2);height:calc(var(--spacing) * 2)}.size-2\\.5{width:calc(var(--spacing) * 2.5);height:calc(var(--spacing) * 2.5)}.size-3{width:calc(var(--spacing) * 3);height:calc(var(--spacing) * 3)}.size-3\\.5{width:calc(var(--spacing) * 3.5);height:calc(var(--spacing) * 3.5)}.size-4{width:calc(var(--spacing) * 4);height:calc(var(--spacing) * 4)}.size-5{width:calc(var(--spacing) * 5);height:calc(var(--spacing) * 5)}.size-6{width:calc(var(--spacing) * 6);height:calc(var(--spacing) * 6)}.size-7{width:calc(var(--spacing) * 7);height:calc(var(--spacing) * 7)}.size-8{width:calc(var(--spacing) * 8);height:calc(var(--spacing) * 8)}.size-9{width:calc(var(--spacing) * 9);height:calc(var(--spacing) * 9)}.size-10{width:calc(var(--spacing) * 10);height:calc(var(--spacing) * 10)}.size-12{width:calc(var(--spacing) * 12);height:calc(var(--spacing) * 12)}.size-16{width:calc(var(--spacing) * 16);height:calc(var(--spacing) * 16)}.size-24{width:calc(var(--spacing) * 24);height:calc(var(--spacing) * 24)}.size-32{width:calc(var(--spacing) * 32);height:calc(var(--spacing) * 32)}.size-\\[1em\\]{width:1em;height:1em}.size-full{width:100%;height:100%}.h-0\\.5{height:calc(var(--spacing) * .5)}.h-1{height:var(--spacing)}.h-1\\.5{height:calc(var(--spacing) * 1.5)}.h-2{height:calc(var(--spacing) * 2)}.h-2\\.5{height:calc(var(--spacing) * 2.5)}.h-3{height:calc(var(--spacing) * 3)}.h-6{height:calc(var(--spacing) * 6)}.h-9{height:calc(var(--spacing) * 9)}.h-10{height:calc(var(--spacing) * 10)}.h-full{height:100%}.h-px{height:1px}.max-h-72{max-height:calc(var(--spacing) * 72)}.max-h-\\[calc\\(100dvh-2rem\\)\\]{max-height:calc(100dvh - 2rem)}.max-h-\\[inherit\\]{max-height:inherit}.min-h-0{min-height:0}.min-h-6{min-height:calc(var(--spacing) * 6)}.min-h-16{min-height:calc(var(--spacing) * 16)}.min-h-28{min-height:calc(var(--spacing) * 28)}.w-0\\.5{width:calc(var(--spacing) * .5)}.w-3{width:calc(var(--spacing) * 3)}.w-7{width:calc(var(--spacing) * 7)}.w-10{width:calc(var(--spacing) * 10)}.w-11{width:calc(var(--spacing) * 11)}.w-12{width:calc(var(--spacing) * 12)}.w-20{width:calc(var(--spacing) * 20)}.w-24{width:calc(var(--spacing) * 24)}.w-40{width:calc(var(--spacing) * 40)}.w-48{width:calc(var(--spacing) * 48)}.w-\\[calc\\(100\\%-2rem\\)\\]{width:calc(100% - 2rem)}.w-full{width:100%}.w-max{width:max-content}.w-px{width:1px}.max-w-3xl{max-width:var(--container-3xl)}.max-w-full{max-width:100%}.max-w-md{max-width:var(--container-md)}.max-w-xl{max-width:var(--container-xl)}.min-w-0{min-width:0}.min-w-9{min-width:calc(var(--spacing) * 9)}.min-w-10{min-width:calc(var(--spacing) * 10)}.min-w-12{min-width:calc(var(--spacing) * 12)}.min-w-16{min-width:calc(var(--spacing) * 16)}.min-w-40{min-width:calc(var(--spacing) * 40)}.min-w-48{min-width:calc(var(--spacing) * 48)}.min-w-full{min-width:100%}.flex-1{flex:1}.flex-shrink{flex-shrink:1}.shrink-0{flex-shrink:0}.grow{flex-grow:1}.border-collapse{border-collapse:collapse}.border-separate{border-collapse:separate}.border-spacing-0{--tw-border-spacing-x:0px;--tw-border-spacing-y:0px;border-spacing:var(--tw-border-spacing-x) var(--tw-border-spacing-y)}.-translate-y-1\\/2{--tw-translate-y:calc(calc(1 / 2 * 100%) * -1);translate:var(--tw-translate-x) var(--tw-translate-y)}.-translate-y-full{--tw-translate-y:-100%;translate:var(--tw-translate-x) var(--tw-translate-y)}.translate-y-0{--tw-translate-y:0px;translate:var(--tw-translate-x) var(--tw-translate-y)}.rotate-90{rotate:90deg}.rotate-180{rotate:180deg}.transform{transform:var(--tw-rotate-x, ) var(--tw-rotate-y, ) var(--tw-rotate-z, ) var(--tw-skew-x, ) var(--tw-skew-y, )}.animate-spin{animation:var(--animate-spin)}.cursor-\\[inherit\\]{cursor:inherit}.cursor-not-allowed{cursor:not-allowed}.cursor-pointer{cursor:pointer}.resize{resize:both}.resize-y{resize:vertical}.list-none{list-style-type:none}.appearance-none{appearance:none}.auto-cols-fr{grid-auto-columns:minmax(0,1fr)}.grid-flow-col{grid-auto-flow:column}.grid-cols-4{grid-template-columns:repeat(4,minmax(0,1fr))}.grid-cols-7{grid-template-columns:repeat(7,minmax(0,1fr))}.grid-cols-\\[1fr_auto\\]{grid-template-columns:1fr auto}.grid-cols-\\[auto_1fr_auto\\]{grid-template-columns:auto 1fr auto}.grid-cols-\\[repeat\\(auto-fit\\,minmax\\(14rem\\,1fr\\)\\)\\]{grid-template-columns:repeat(auto-fit,minmax(14rem,1fr))}.flex-col{flex-direction:column}.flex-row-reverse{flex-direction:row-reverse}.flex-wrap{flex-wrap:wrap}.items-baseline{align-items:baseline}.items-center{align-items:center}.items-end{align-items:flex-end}.items-start{align-items:flex-start}.justify-between{justify-content:space-between}.justify-center{justify-content:center}.justify-end{justify-content:flex-end}.justify-start{justify-content:flex-start}.gap-0{gap:0}.gap-0\\.5{gap:calc(var(--spacing) * .5)}.gap-1{gap:var(--spacing)}.gap-1\\.5{gap:calc(var(--spacing) * 1.5)}.gap-2{gap:calc(var(--spacing) * 2)}.gap-3{gap:calc(var(--spacing) * 3)}.gap-4{gap:calc(var(--spacing) * 4)}.gap-5{gap:calc(var(--spacing) * 5)}.gap-6{gap:calc(var(--spacing) * 6)}.gap-8{gap:calc(var(--spacing) * 8)}.gap-x-2{column-gap:calc(var(--spacing) * 2)}.gap-x-3{column-gap:calc(var(--spacing) * 3)}.gap-x-4{column-gap:calc(var(--spacing) * 4)}.gap-x-5{column-gap:calc(var(--spacing) * 5)}.gap-x-6{column-gap:calc(var(--spacing) * 6)}.gap-x-8{column-gap:calc(var(--spacing) * 8)}.gap-y-1{row-gap:var(--spacing)}.gap-y-2{row-gap:calc(var(--spacing) * 2)}.gap-y-4{row-gap:calc(var(--spacing) * 4)}.self-center{align-self:center}.self-stretch{align-self:stretch}.justify-self-start{justify-self:flex-start}.truncate{text-overflow:ellipsis;white-space:nowrap;overflow:hidden}.overflow-auto{overflow:auto}.overflow-hidden{overflow:hidden}.overflow-visible{overflow:visible}.overflow-x-auto{overflow-x:auto}.overflow-y-auto{overflow-y:auto}.rounded{border-radius:.25rem}.rounded-\\[0\\.3rem\\]{border-radius:.3rem}.rounded-\\[inherit\\]{border-radius:inherit}.rounded-full{border-radius:2147483647px}.rounded-sm{border-radius:var(--radius-sm)}.rounded-ui{border-radius:var(--radius-ui)}.rounded-t-\\[inherit\\]{border-top-left-radius:inherit;border-top-right-radius:inherit}.rounded-t-ui{border-top-left-radius:var(--radius-ui);border-top-right-radius:var(--radius-ui)}.rounded-l-\\[1\\.25rem\\]{border-top-left-radius:1.25rem;border-bottom-left-radius:1.25rem}.rounded-l-ui{border-top-left-radius:var(--radius-ui);border-bottom-left-radius:var(--radius-ui)}.rounded-r-ui{border-top-right-radius:var(--radius-ui);border-bottom-right-radius:var(--radius-ui)}.rounded-b-\\[inherit\\]{border-bottom-right-radius:inherit;border-bottom-left-radius:inherit}.rounded-b-ui{border-bottom-right-radius:var(--radius-ui);border-bottom-left-radius:var(--radius-ui)}.border{border-style:var(--tw-border-style);border-width:1px}.border-2{border-style:var(--tw-border-style);border-width:2px}.border-t{border-top-style:var(--tw-border-style);border-top-width:1px}.border-t-2{border-top-style:var(--tw-border-style);border-top-width:2px}.border-r{border-right-style:var(--tw-border-style);border-right-width:1px}.border-b{border-bottom-style:var(--tw-border-style);border-bottom-width:1px}.border-b-2{border-bottom-style:var(--tw-border-style);border-bottom-width:2px}.border-b-4{border-bottom-style:var(--tw-border-style);border-bottom-width:4px}.border-l{border-left-style:var(--tw-border-style);border-left-width:1px}.border-dashed{--tw-border-style:dashed;border-style:dashed}.border-border{border-color:var(--color-border)}.border-danger,.border-danger\\/20{border-color:var(--color-danger)}@supports (color:color-mix(in lab, red, red)){.border-danger\\/20{border-color:color-mix(in oklab, var(--color-danger) 20%, transparent)}}.border-danger\\/30{border-color:var(--color-danger)}@supports (color:color-mix(in lab, red, red)){.border-danger\\/30{border-color:color-mix(in oklab, var(--color-danger) 30%, transparent)}}.border-danger\\/40{border-color:var(--color-danger)}@supports (color:color-mix(in lab, red, red)){.border-danger\\/40{border-color:color-mix(in oklab, var(--color-danger) 40%, transparent)}}.border-info,.border-info\\/20{border-color:var(--color-info)}@supports (color:color-mix(in lab, red, red)){.border-info\\/20{border-color:color-mix(in oklab, var(--color-info) 20%, transparent)}}.border-info\\/30{border-color:var(--color-info)}@supports (color:color-mix(in lab, red, red)){.border-info\\/30{border-color:color-mix(in oklab, var(--color-info) 30%, transparent)}}.border-muted,.border-muted\\/20{border-color:var(--color-muted)}@supports (color:color-mix(in lab, red, red)){.border-muted\\/20{border-color:color-mix(in oklab, var(--color-muted) 20%, transparent)}}.border-muted\\/50{border-color:var(--color-muted)}@supports (color:color-mix(in lab, red, red)){.border-muted\\/50{border-color:color-mix(in oklab, var(--color-muted) 50%, transparent)}}.border-primary,.border-primary\\/20{border-color:var(--color-primary)}@supports (color:color-mix(in lab, red, red)){.border-primary\\/20{border-color:color-mix(in oklab, var(--color-primary) 20%, transparent)}}.border-primary\\/30{border-color:var(--color-primary)}@supports (color:color-mix(in lab, red, red)){.border-primary\\/30{border-color:color-mix(in oklab, var(--color-primary) 30%, transparent)}}.border-slate-200{border-color:var(--color-slate-200)}.border-slate-700{border-color:var(--color-slate-700)}.border-slate-900{border-color:var(--color-slate-900)}.border-success,.border-success\\/20{border-color:var(--color-success)}@supports (color:color-mix(in lab, red, red)){.border-success\\/20{border-color:color-mix(in oklab, var(--color-success) 20%, transparent)}}.border-success\\/30{border-color:var(--color-success)}@supports (color:color-mix(in lab, red, red)){.border-success\\/30{border-color:color-mix(in oklab, var(--color-success) 30%, transparent)}}.border-transparent{border-color:#0000}.border-warning,.border-warning\\/20{border-color:var(--color-warning)}@supports (color:color-mix(in lab, red, red)){.border-warning\\/20{border-color:color-mix(in oklab, var(--color-warning) 20%, transparent)}}.border-warning\\/30{border-color:var(--color-warning)}@supports (color:color-mix(in lab, red, red)){.border-warning\\/30{border-color:color-mix(in oklab, var(--color-warning) 30%, transparent)}}.border-white{border-color:var(--color-white)}.border-t-danger{border-top-color:var(--color-danger)}.border-t-primary{border-top-color:var(--color-primary)}.border-t-success{border-top-color:var(--color-success)}.border-t-warning{border-top-color:var(--color-warning)}.border-l-white\\/30{border-left-color:#ffffff4d}@supports (color:color-mix(in lab, red, red)){.border-l-white\\/30{border-left-color:color-mix(in oklab, var(--color-white) 30%, transparent)}}.bg-border{background-color:var(--color-border)}.bg-danger,.bg-danger\\/10{background-color:var(--color-danger)}@supports (color:color-mix(in lab, red, red)){.bg-danger\\/10{background-color:color-mix(in oklab, var(--color-danger) 10%, transparent)}}.bg-danger\\/15{background-color:var(--color-danger)}@supports (color:color-mix(in lab, red, red)){.bg-danger\\/15{background-color:color-mix(in oklab, var(--color-danger) 15%, transparent)}}.bg-info,.bg-info\\/10{background-color:var(--color-info)}@supports (color:color-mix(in lab, red, red)){.bg-info\\/10{background-color:color-mix(in oklab, var(--color-info) 10%, transparent)}}.bg-info\\/15{background-color:var(--color-info)}@supports (color:color-mix(in lab, red, red)){.bg-info\\/15{background-color:color-mix(in oklab, var(--color-info) 15%, transparent)}}.bg-muted,.bg-muted\\/5{background-color:var(--color-muted)}@supports (color:color-mix(in lab, red, red)){.bg-muted\\/5{background-color:color-mix(in oklab, var(--color-muted) 5%, transparent)}}.bg-muted\\/10{background-color:var(--color-muted)}@supports (color:color-mix(in lab, red, red)){.bg-muted\\/10{background-color:color-mix(in oklab, var(--color-muted) 10%, transparent)}}.bg-muted\\/15{background-color:var(--color-muted)}@supports (color:color-mix(in lab, red, red)){.bg-muted\\/15{background-color:color-mix(in oklab, var(--color-muted) 15%, transparent)}}.bg-muted\\/20{background-color:var(--color-muted)}@supports (color:color-mix(in lab, red, red)){.bg-muted\\/20{background-color:color-mix(in oklab, var(--color-muted) 20%, transparent)}}.bg-muted\\/25{background-color:var(--color-muted)}@supports (color:color-mix(in lab, red, red)){.bg-muted\\/25{background-color:color-mix(in oklab, var(--color-muted) 25%, transparent)}}.bg-muted\\/30{background-color:var(--color-muted)}@supports (color:color-mix(in lab, red, red)){.bg-muted\\/30{background-color:color-mix(in oklab, var(--color-muted) 30%, transparent)}}.bg-primary,.bg-primary\\/5{background-color:var(--color-primary)}@supports (color:color-mix(in lab, red, red)){.bg-primary\\/5{background-color:color-mix(in oklab, var(--color-primary) 5%, transparent)}}.bg-primary\\/10{background-color:var(--color-primary)}@supports (color:color-mix(in lab, red, red)){.bg-primary\\/10{background-color:color-mix(in oklab, var(--color-primary) 10%, transparent)}}.bg-primary\\/15{background-color:var(--color-primary)}@supports (color:color-mix(in lab, red, red)){.bg-primary\\/15{background-color:color-mix(in oklab, var(--color-primary) 15%, transparent)}}.bg-primary\\/25{background-color:var(--color-primary)}@supports (color:color-mix(in lab, red, red)){.bg-primary\\/25{background-color:color-mix(in oklab, var(--color-primary) 25%, transparent)}}.bg-slate-900{background-color:var(--color-slate-900)}.bg-success,.bg-success\\/10{background-color:var(--color-success)}@supports (color:color-mix(in lab, red, red)){.bg-success\\/10{background-color:color-mix(in oklab, var(--color-success) 10%, transparent)}}.bg-success\\/15{background-color:var(--color-success)}@supports (color:color-mix(in lab, red, red)){.bg-success\\/15{background-color:color-mix(in oklab, var(--color-success) 15%, transparent)}}.bg-surface,.bg-surface\\/15{background-color:var(--color-surface)}@supports (color:color-mix(in lab, red, red)){.bg-surface\\/15{background-color:color-mix(in oklab, var(--color-surface) 15%, transparent)}}.bg-text{background-color:var(--color-text)}.bg-transparent{background-color:#0000}.bg-warning,.bg-warning\\/10{background-color:var(--color-warning)}@supports (color:color-mix(in lab, red, red)){.bg-warning\\/10{background-color:color-mix(in oklab, var(--color-warning) 10%, transparent)}}.bg-warning\\/15{background-color:var(--color-warning)}@supports (color:color-mix(in lab, red, red)){.bg-warning\\/15{background-color:color-mix(in oklab, var(--color-warning) 15%, transparent)}}.bg-white{background-color:var(--color-white)}.bg-linear-to-br{--tw-gradient-position:to bottom right}@supports (background-image:linear-gradient(in lab, red, red)){.bg-linear-to-br{--tw-gradient-position:to bottom right in oklab}}.bg-linear-to-br{background-image:linear-gradient(var(--tw-gradient-stops))}.bg-linear-to-r{--tw-gradient-position:to right}@supports (background-image:linear-gradient(in lab, red, red)){.bg-linear-to-r{--tw-gradient-position:to right in oklab}}.bg-linear-to-r{background-image:linear-gradient(var(--tw-gradient-stops))}.from-info{--tw-gradient-from:var(--color-info);--tw-gradient-stops:var(--tw-gradient-via-stops,var(--tw-gradient-position), var(--tw-gradient-from) var(--tw-gradient-from-position), var(--tw-gradient-to) var(--tw-gradient-to-position))}.from-primary{--tw-gradient-from:var(--color-primary);--tw-gradient-stops:var(--tw-gradient-via-stops,var(--tw-gradient-position), var(--tw-gradient-from) var(--tw-gradient-from-position), var(--tw-gradient-to) var(--tw-gradient-to-position))}.via-primary{--tw-gradient-via:var(--color-primary);--tw-gradient-via-stops:var(--tw-gradient-position), var(--tw-gradient-from) var(--tw-gradient-from-position), var(--tw-gradient-via) var(--tw-gradient-via-position), var(--tw-gradient-to) var(--tw-gradient-to-position);--tw-gradient-stops:var(--tw-gradient-via-stops)}.to-danger{--tw-gradient-to:var(--color-danger);--tw-gradient-stops:var(--tw-gradient-via-stops,var(--tw-gradient-position), var(--tw-gradient-from) var(--tw-gradient-from-position), var(--tw-gradient-to) var(--tw-gradient-to-position))}.to-info{--tw-gradient-to:var(--color-info);--tw-gradient-stops:var(--tw-gradient-via-stops,var(--tw-gradient-position), var(--tw-gradient-from) var(--tw-gradient-from-position), var(--tw-gradient-to) var(--tw-gradient-to-position))}.fill-danger,.fill-danger\\/15{fill:var(--color-danger)}@supports (color:color-mix(in lab, red, red)){.fill-danger\\/15{fill:color-mix(in oklab, var(--color-danger) 15%, transparent)}}.fill-info,.fill-info\\/15{fill:var(--color-info)}@supports (color:color-mix(in lab, red, red)){.fill-info\\/15{fill:color-mix(in oklab, var(--color-info) 15%, transparent)}}.fill-primary,.fill-primary\\/15{fill:var(--color-primary)}@supports (color:color-mix(in lab, red, red)){.fill-primary\\/15{fill:color-mix(in oklab, var(--color-primary) 15%, transparent)}}.fill-success,.fill-success\\/15{fill:var(--color-success)}@supports (color:color-mix(in lab, red, red)){.fill-success\\/15{fill:color-mix(in oklab, var(--color-success) 15%, transparent)}}.fill-warning,.fill-warning\\/15{fill:var(--color-warning)}@supports (color:color-mix(in lab, red, red)){.fill-warning\\/15{fill:color-mix(in oklab, var(--color-warning) 15%, transparent)}}.stroke-danger{stroke:var(--color-danger)}.stroke-info{stroke:var(--color-info)}.stroke-muted,.stroke-muted\\/20{stroke:var(--color-muted)}@supports (color:color-mix(in lab, red, red)){.stroke-muted\\/20{stroke:color-mix(in oklab, var(--color-muted) 20%, transparent)}}.stroke-primary{stroke:var(--color-primary)}.stroke-success{stroke:var(--color-success)}.stroke-warning{stroke:var(--color-warning)}.stroke-white{stroke:var(--color-white)}.object-cover{object-fit:cover}.p-0{padding:0}.p-0\\.5{padding:calc(var(--spacing) * .5)}.p-1{padding:var(--spacing)}.p-2{padding:calc(var(--spacing) * 2)}.p-4{padding:calc(var(--spacing) * 4)}.p-5{padding:calc(var(--spacing) * 5)}.p-6{padding:calc(var(--spacing) * 6)}.p-8{padding:calc(var(--spacing) * 8)}.px-0{padding-inline:0}.px-1{padding-inline:var(--spacing)}.px-1\\.5{padding-inline:calc(var(--spacing) * 1.5)}.px-2{padding-inline:calc(var(--spacing) * 2)}.px-2\\.5{padding-inline:calc(var(--spacing) * 2.5)}.px-3{padding-inline:calc(var(--spacing) * 3)}.px-4{padding-inline:calc(var(--spacing) * 4)}.px-5{padding-inline:calc(var(--spacing) * 5)}.px-6{padding-inline:calc(var(--spacing) * 6)}.py-0{padding-block:0}.py-0\\.5{padding-block:calc(var(--spacing) * .5)}.py-1{padding-block:var(--spacing)}.py-1\\.5{padding-block:calc(var(--spacing) * 1.5)}.py-2{padding-block:calc(var(--spacing) * 2)}.py-2\\.5{padding-block:calc(var(--spacing) * 2.5)}.py-3{padding-block:calc(var(--spacing) * 3)}.py-3\\.5{padding-block:calc(var(--spacing) * 3.5)}.py-4{padding-block:calc(var(--spacing) * 4)}.py-5{padding-block:calc(var(--spacing) * 5)}.py-6{padding-block:calc(var(--spacing) * 6)}.py-8{padding-block:calc(var(--spacing) * 8)}.py-10{padding-block:calc(var(--spacing) * 10)}.py-16{padding-block:calc(var(--spacing) * 16)}.pt-1{padding-top:var(--spacing)}.pt-1\\.5{padding-top:calc(var(--spacing) * 1.5)}.pt-6{padding-top:calc(var(--spacing) * 6)}.pt-8{padding-top:calc(var(--spacing) * 8)}.pr-0{padding-right:0}.pr-1{padding-right:var(--spacing)}.pr-2{padding-right:calc(var(--spacing) * 2)}.pr-3{padding-right:calc(var(--spacing) * 3)}.pr-6{padding-right:calc(var(--spacing) * 6)}.pr-8{padding-right:calc(var(--spacing) * 8)}.pr-10{padding-right:calc(var(--spacing) * 10)}.pr-14{padding-right:calc(var(--spacing) * 14)}.pb-1{padding-bottom:var(--spacing)}.pb-1\\.5{padding-bottom:calc(var(--spacing) * 1.5)}.pb-2{padding-bottom:calc(var(--spacing) * 2)}.pb-5{padding-bottom:calc(var(--spacing) * 5)}.pb-6{padding-bottom:calc(var(--spacing) * 6)}.pl-3{padding-left:calc(var(--spacing) * 3)}.pl-4{padding-left:calc(var(--spacing) * 4)}.pl-6{padding-left:calc(var(--spacing) * 6)}.text-center{text-align:center}.text-left{text-align:left}.text-right{text-align:right}.align-middle{vertical-align:middle}.font-mono{font-family:var(--font-mono)}.text-2xl{font-size:var(--text-2xl);line-height:var(--tw-leading,var(--text-2xl--line-height))}.text-3xl{font-size:var(--text-3xl);line-height:var(--tw-leading,var(--text-3xl--line-height))}.text-4xl{font-size:var(--text-4xl);line-height:var(--tw-leading,var(--text-4xl--line-height))}.text-5xl{font-size:var(--text-5xl);line-height:var(--tw-leading,var(--text-5xl--line-height))}.text-7xl{font-size:var(--text-7xl);line-height:var(--tw-leading,var(--text-7xl--line-height))}.text-base{font-size:var(--text-base);line-height:var(--tw-leading,var(--text-base--line-height))}.text-lg{font-size:var(--text-lg);line-height:var(--tw-leading,var(--text-lg--line-height))}.text-sm{font-size:var(--text-sm);line-height:var(--tw-leading,var(--text-sm--line-height))}.text-xl{font-size:var(--text-xl);line-height:var(--tw-leading,var(--text-xl--line-height))}.text-xs{font-size:var(--text-xs);line-height:var(--tw-leading,var(--text-xs--line-height))}.text-\\[0\\.625rem\\]{font-size:.625rem}.text-\\[clamp\\(8rem\\,30vw\\,30rem\\)\\]{font-size:clamp(8rem,30vw,30rem)}.leading-4{--tw-leading:calc(var(--spacing) * 4);line-height:calc(var(--spacing) * 4)}.leading-none{--tw-leading:1;line-height:1}.leading-relaxed{--tw-leading:var(--leading-relaxed);line-height:var(--leading-relaxed)}.font-black{--tw-font-weight:var(--font-weight-black);font-weight:var(--font-weight-black)}.font-bold{--tw-font-weight:var(--font-weight-bold);font-weight:var(--font-weight-bold)}.font-medium{--tw-font-weight:var(--font-weight-medium);font-weight:var(--font-weight-medium)}.font-semibold{--tw-font-weight:var(--font-weight-semibold);font-weight:var(--font-weight-semibold)}.tracking-tight{--tw-tracking:var(--tracking-tight);letter-spacing:var(--tracking-tight)}.tracking-tighter{--tw-tracking:var(--tracking-tighter);letter-spacing:var(--tracking-tighter)}.tracking-wide{--tw-tracking:var(--tracking-wide);letter-spacing:var(--tracking-wide)}.tracking-wider{--tw-tracking:var(--tracking-wider);letter-spacing:var(--tracking-wider)}.text-balance{text-wrap:balance}.text-pretty{text-wrap:pretty}.whitespace-nowrap{white-space:nowrap}.text-black\\/10{color:#0000001a}@supports (color:color-mix(in lab, red, red)){.text-black\\/10{color:color-mix(in oklab, var(--color-black) 10%, transparent)}}.text-danger{color:var(--color-danger)}.text-info{color:var(--color-info)}.text-muted,.text-muted\\/10{color:var(--color-muted)}@supports (color:color-mix(in lab, red, red)){.text-muted\\/10{color:color-mix(in oklab, var(--color-muted) 10%, transparent)}}.text-muted\\/60{color:var(--color-muted)}@supports (color:color-mix(in lab, red, red)){.text-muted\\/60{color:color-mix(in oklab, var(--color-muted) 60%, transparent)}}.text-primary{color:var(--color-primary)}.text-slate-900{color:var(--color-slate-900)}.text-success{color:var(--color-success)}.text-surface,.text-surface\\/40{color:var(--color-surface)}@supports (color:color-mix(in lab, red, red)){.text-surface\\/40{color:color-mix(in oklab, var(--color-surface) 40%, transparent)}}.text-text{color:var(--color-text)}.text-warning{color:var(--color-warning)}.text-white{color:var(--color-white)}.\\[text-transform\\:inherit\\]{text-transform:inherit}.normal-case{text-transform:none}.uppercase{text-transform:uppercase}.tabular-nums{--tw-numeric-spacing:tabular-nums;font-variant-numeric:var(--tw-ordinal, ) var(--tw-slashed-zero, ) var(--tw-numeric-figure, ) var(--tw-numeric-spacing, ) var(--tw-numeric-fraction, )}.no-underline{text-decoration-line:none}.underline{text-decoration-line:underline}.underline-offset-2{text-underline-offset:2px}.accent-primary{accent-color:var(--color-primary)}.opacity-0{opacity:0}.opacity-25{opacity:.25}.opacity-50{opacity:.5}.opacity-60{opacity:.6}.opacity-70{opacity:.7}.opacity-80{opacity:.8}.opacity-90{opacity:.9}.shadow{--tw-shadow:0 1px 3px 0 var(--tw-shadow-color,#0000001a), 0 1px 2px -1px var(--tw-shadow-color,#0000001a);box-shadow:var(--tw-inset-shadow), var(--tw-inset-ring-shadow), var(--tw-ring-offset-shadow), var(--tw-ring-shadow), var(--tw-shadow)}.shadow-2xl{--tw-shadow:0 25px 50px -12px var(--tw-shadow-color,#00000040);box-shadow:var(--tw-inset-shadow), var(--tw-inset-ring-shadow), var(--tw-ring-offset-shadow), var(--tw-ring-shadow), var(--tw-shadow)}.shadow-lg{--tw-shadow:0 10px 15px -3px var(--tw-shadow-color,#0000001a), 0 4px 6px -4px var(--tw-shadow-color,#0000001a);box-shadow:var(--tw-inset-shadow), var(--tw-inset-ring-shadow), var(--tw-ring-offset-shadow), var(--tw-ring-shadow), var(--tw-shadow)}.shadow-sm{--tw-shadow:0 1px 3px 0 var(--tw-shadow-color,#0000001a), 0 1px 2px -1px var(--tw-shadow-color,#0000001a);box-shadow:var(--tw-inset-shadow), var(--tw-inset-ring-shadow), var(--tw-ring-offset-shadow), var(--tw-ring-shadow), var(--tw-shadow)}.ring{--tw-ring-shadow:var(--tw-ring-inset, ) 0 0 0 calc(1px + var(--tw-ring-offset-width)) var(--tw-ring-color,currentcolor);box-shadow:var(--tw-inset-shadow), var(--tw-inset-ring-shadow), var(--tw-ring-offset-shadow), var(--tw-ring-shadow), var(--tw-shadow)}.ring-2{--tw-ring-shadow:var(--tw-ring-inset, ) 0 0 0 calc(2px + var(--tw-ring-offset-width)) var(--tw-ring-color,currentcolor);box-shadow:var(--tw-inset-shadow), var(--tw-inset-ring-shadow), var(--tw-ring-offset-shadow), var(--tw-ring-shadow), var(--tw-shadow)}.ring-4{--tw-ring-shadow:var(--tw-ring-inset, ) 0 0 0 calc(4px + var(--tw-ring-offset-width)) var(--tw-ring-color,currentcolor);box-shadow:var(--tw-inset-shadow), var(--tw-inset-ring-shadow), var(--tw-ring-offset-shadow), var(--tw-ring-shadow), var(--tw-shadow)}.ring-surface{--tw-ring-color:var(--color-surface)}.outline{outline-style:var(--tw-outline-style);outline-width:1px}.outline-2{outline-style:var(--tw-outline-style);outline-width:2px}.-outline-offset-2{outline-offset:calc(2px * -1)}.outline-primary{outline-color:var(--color-primary)}.backdrop-blur{--tw-backdrop-blur:blur(8px);-webkit-backdrop-filter:var(--tw-backdrop-blur, ) var(--tw-backdrop-brightness, ) var(--tw-backdrop-contrast, ) var(--tw-backdrop-grayscale, ) var(--tw-backdrop-hue-rotate, ) var(--tw-backdrop-invert, ) var(--tw-backdrop-opacity, ) var(--tw-backdrop-saturate, ) var(--tw-backdrop-sepia, );backdrop-filter:var(--tw-backdrop-blur, ) var(--tw-backdrop-brightness, ) var(--tw-backdrop-contrast, ) var(--tw-backdrop-grayscale, ) var(--tw-backdrop-hue-rotate, ) var(--tw-backdrop-invert, ) var(--tw-backdrop-opacity, ) var(--tw-backdrop-saturate, ) var(--tw-backdrop-sepia, )}.transition{transition-property:color,background-color,border-color,outline-color,text-decoration-color,fill,stroke,--tw-gradient-from,--tw-gradient-via,--tw-gradient-to,opacity,box-shadow,transform,translate,scale,rotate,filter,-webkit-backdrop-filter,backdrop-filter,display,content-visibility,overlay,pointer-events;transition-timing-function:var(--tw-ease,var(--default-transition-timing-function));transition-duration:var(--tw-duration,var(--default-transition-duration))}.transition-\\[height\\]{transition-property:height;transition-timing-function:var(--tw-ease,var(--default-transition-timing-function));transition-duration:var(--tw-duration,var(--default-transition-duration))}.transition-\\[stroke-dasharray\\]{transition-property:stroke-dasharray;transition-timing-function:var(--tw-ease,var(--default-transition-timing-function));transition-duration:var(--tw-duration,var(--default-transition-duration))}.transition-\\[width\\]{transition-property:width;transition-timing-function:var(--tw-ease,var(--default-transition-timing-function));transition-duration:var(--tw-duration,var(--default-transition-duration))}.transition-colors{transition-property:color,background-color,border-color,outline-color,text-decoration-color,fill,stroke,--tw-gradient-from,--tw-gradient-via,--tw-gradient-to;transition-timing-function:var(--tw-ease,var(--default-transition-timing-function));transition-duration:var(--tw-duration,var(--default-transition-duration))}.transition-transform{transition-property:transform,translate,scale,rotate;transition-timing-function:var(--tw-ease,var(--default-transition-timing-function));transition-duration:var(--tw-duration,var(--default-transition-duration))}.duration-300{--tw-duration:.3s;transition-duration:.3s}.duration-500{--tw-duration:.5s;transition-duration:.5s}.contain-inline-size{--tw-contain-size:inline-size;contain:var(--tw-contain-size, ) var(--tw-contain-layout, ) var(--tw-contain-paint, ) var(--tw-contain-style, )}.outline-none{--tw-outline-style:none;outline-style:none}.select-none{-webkit-user-select:none;user-select:none}:is(:where(.peer):checked~.peer-checked\\:translate-x-5){--tw-translate-x:calc(var(--spacing) * 5);translate:var(--tw-translate-x) var(--tw-translate-y)}:is(:where(.peer):checked~.peer-checked\\:border-primary){border-color:var(--color-primary)}:is(:where(.peer):checked~.peer-checked\\:bg-primary){background-color:var(--color-primary)}:is(:where(.peer):checked~.peer-checked\\:opacity-100){opacity:1}:is(:where(.peer):focus-visible~.peer-focus-visible\\:outline-2){outline-style:var(--tw-outline-style);outline-width:2px}:is(:where(.peer):focus-visible~.peer-focus-visible\\:outline-offset-2){outline-offset:2px}:is(:where(.peer):focus-visible~.peer-focus-visible\\:outline-primary){outline-color:var(--color-primary)}.placeholder\\:text-muted::placeholder{color:var(--color-muted)}.last\\:border-b-0:last-child{border-bottom-style:var(--tw-border-style);border-bottom-width:0}.empty\\:hidden:empty{display:none}.focus-within\\:outline-2:focus-within{outline-style:var(--tw-outline-style);outline-width:2px}.focus-within\\:outline-offset-1:focus-within{outline-offset:1px}.focus-within\\:outline-offset-2:focus-within{outline-offset:2px}.focus-within\\:outline-primary:focus-within{outline-color:var(--color-primary)}@media (hover:hover){.hover\\:border-border:hover{border-color:var(--color-border)}.hover\\:border-primary-hover:hover{border-color:var(--color-primary-hover)}.hover\\:bg-danger\\/10:hover{background-color:var(--color-danger)}@supports (color:color-mix(in lab, red, red)){.hover\\:bg-danger\\/10:hover{background-color:color-mix(in oklab, var(--color-danger) 10%, transparent)}}.hover\\:bg-danger\\/90:hover{background-color:var(--color-danger)}@supports (color:color-mix(in lab, red, red)){.hover\\:bg-danger\\/90:hover{background-color:color-mix(in oklab, var(--color-danger) 90%, transparent)}}.hover\\:bg-info\\/10:hover{background-color:var(--color-info)}@supports (color:color-mix(in lab, red, red)){.hover\\:bg-info\\/10:hover{background-color:color-mix(in oklab, var(--color-info) 10%, transparent)}}.hover\\:bg-info\\/90:hover{background-color:var(--color-info)}@supports (color:color-mix(in lab, red, red)){.hover\\:bg-info\\/90:hover{background-color:color-mix(in oklab, var(--color-info) 90%, transparent)}}.hover\\:bg-muted\\/5:hover{background-color:var(--color-muted)}@supports (color:color-mix(in lab, red, red)){.hover\\:bg-muted\\/5:hover{background-color:color-mix(in oklab, var(--color-muted) 5%, transparent)}}.hover\\:bg-muted\\/10:hover{background-color:var(--color-muted)}@supports (color:color-mix(in lab, red, red)){.hover\\:bg-muted\\/10:hover{background-color:color-mix(in oklab, var(--color-muted) 10%, transparent)}}.hover\\:bg-primary-hover:hover{background-color:var(--color-primary-hover)}.hover\\:bg-primary\\/10:hover{background-color:var(--color-primary)}@supports (color:color-mix(in lab, red, red)){.hover\\:bg-primary\\/10:hover{background-color:color-mix(in oklab, var(--color-primary) 10%, transparent)}}.hover\\:bg-slate-100:hover{background-color:var(--color-slate-100)}.hover\\:bg-slate-800:hover{background-color:var(--color-slate-800)}.hover\\:bg-slate-900\\/10:hover{background-color:#0f172b1a}@supports (color:color-mix(in lab, red, red)){.hover\\:bg-slate-900\\/10:hover{background-color:color-mix(in oklab, var(--color-slate-900) 10%, transparent)}}.hover\\:bg-success\\/10:hover{background-color:var(--color-success)}@supports (color:color-mix(in lab, red, red)){.hover\\:bg-success\\/10:hover{background-color:color-mix(in oklab, var(--color-success) 10%, transparent)}}.hover\\:bg-success\\/90:hover{background-color:var(--color-success)}@supports (color:color-mix(in lab, red, red)){.hover\\:bg-success\\/90:hover{background-color:color-mix(in oklab, var(--color-success) 90%, transparent)}}.hover\\:bg-warning\\/10:hover{background-color:var(--color-warning)}@supports (color:color-mix(in lab, red, red)){.hover\\:bg-warning\\/10:hover{background-color:color-mix(in oklab, var(--color-warning) 10%, transparent)}}.hover\\:bg-warning\\/90:hover{background-color:var(--color-warning)}@supports (color:color-mix(in lab, red, red)){.hover\\:bg-warning\\/90:hover{background-color:color-mix(in oklab, var(--color-warning) 90%, transparent)}}.hover\\:bg-white\\/10:hover{background-color:#ffffff1a}@supports (color:color-mix(in lab, red, red)){.hover\\:bg-white\\/10:hover{background-color:color-mix(in oklab, var(--color-white) 10%, transparent)}}.hover\\:text-primary:hover{color:var(--color-primary)}.hover\\:text-text:hover{color:var(--color-text)}.hover\\:underline:hover{text-decoration-line:underline}}.focus-visible\\:z-10:focus-visible{z-index:10}.focus-visible\\:outline-2:focus-visible{outline-style:var(--tw-outline-style);outline-width:2px}.focus-visible\\:-outline-offset-2:focus-visible{outline-offset:calc(2px * -1)}.focus-visible\\:outline-offset-2:focus-visible{outline-offset:2px}.focus-visible\\:outline-primary:focus-visible{outline-color:var(--color-primary)}.disabled\\:cursor-not-allowed:disabled{cursor:not-allowed}.disabled\\:opacity-40:disabled{opacity:.4}.disabled\\:opacity-50:disabled{opacity:.5}.disabled\\:opacity-60:disabled{opacity:.6}@media (prefers-reduced-motion:reduce){.motion-reduce\\:animate-none{animation:none}.motion-reduce\\:transition-none{transition-property:none}}@media (width>=40rem){.sm\\:text-4xl{font-size:var(--text-4xl);line-height:var(--tw-leading,var(--text-4xl--line-height))}}@container (width>=32rem){.\\@lg\\:px-10{padding-inline:calc(var(--spacing) * 10)}}}@property --tw-border-spacing-x{syntax:\"<length>\";inherits:false;initial-value:0}@property --tw-border-spacing-y{syntax:\"<length>\";inherits:false;initial-value:0}@property --tw-translate-x{syntax:\"*\";inherits:false;initial-value:0}@property --tw-translate-y{syntax:\"*\";inherits:false;initial-value:0}@property --tw-translate-z{syntax:\"*\";inherits:false;initial-value:0}@property --tw-rotate-x{syntax:\"*\";inherits:false}@property --tw-rotate-y{syntax:\"*\";inherits:false}@property --tw-rotate-z{syntax:\"*\";inherits:false}@property --tw-skew-x{syntax:\"*\";inherits:false}@property --tw-skew-y{syntax:\"*\";inherits:false}@property --tw-border-style{syntax:\"*\";inherits:false;initial-value:solid}@property --tw-gradient-position{syntax:\"*\";inherits:false}@property --tw-gradient-from{syntax:\"<color>\";inherits:false;initial-value:#0000}@property --tw-gradient-via{syntax:\"<color>\";inherits:false;initial-value:#0000}@property --tw-gradient-to{syntax:\"<color>\";inherits:false;initial-value:#0000}@property --tw-gradient-stops{syntax:\"*\";inherits:false}@property --tw-gradient-via-stops{syntax:\"*\";inherits:false}@property --tw-gradient-from-position{syntax:\"<length-percentage>\";inherits:false;initial-value:0%}@property --tw-gradient-via-position{syntax:\"<length-percentage>\";inherits:false;initial-value:50%}@property --tw-gradient-to-position{syntax:\"<length-percentage>\";inherits:false;initial-value:100%}@property --tw-leading{syntax:\"*\";inherits:false}@property --tw-font-weight{syntax:\"*\";inherits:false}@property --tw-tracking{syntax:\"*\";inherits:false}@property --tw-ordinal{syntax:\"*\";inherits:false}@property --tw-slashed-zero{syntax:\"*\";inherits:false}@property --tw-numeric-figure{syntax:\"*\";inherits:false}@property --tw-numeric-spacing{syntax:\"*\";inherits:false}@property --tw-numeric-fraction{syntax:\"*\";inherits:false}@property --tw-shadow{syntax:\"*\";inherits:false;initial-value:0 0 #0000}@property --tw-shadow-color{syntax:\"*\";inherits:false}@property --tw-shadow-alpha{syntax:\"<percentage>\";inherits:false;initial-value:100%}@property --tw-inset-shadow{syntax:\"*\";inherits:false;initial-value:0 0 #0000}@property --tw-inset-shadow-color{syntax:\"*\";inherits:false}@property --tw-inset-shadow-alpha{syntax:\"<percentage>\";inherits:false;initial-value:100%}@property --tw-ring-color{syntax:\"*\";inherits:false}@property --tw-ring-shadow{syntax:\"*\";inherits:false;initial-value:0 0 #0000}@property --tw-inset-ring-color{syntax:\"*\";inherits:false}@property --tw-inset-ring-shadow{syntax:\"*\";inherits:false;initial-value:0 0 #0000}@property --tw-ring-inset{syntax:\"*\";inherits:false}@property --tw-ring-offset-width{syntax:\"<length>\";inherits:false;initial-value:0}@property --tw-ring-offset-color{syntax:\"*\";inherits:false;initial-value:#fff}@property --tw-ring-offset-shadow{syntax:\"*\";inherits:false;initial-value:0 0 #0000}@property --tw-outline-style{syntax:\"*\";inherits:false;initial-value:solid}@property --tw-backdrop-blur{syntax:\"*\";inherits:false}@property --tw-backdrop-brightness{syntax:\"*\";inherits:false}@property --tw-backdrop-contrast{syntax:\"*\";inherits:false}@property --tw-backdrop-grayscale{syntax:\"*\";inherits:false}@property --tw-backdrop-hue-rotate{syntax:\"*\";inherits:false}@property --tw-backdrop-invert{syntax:\"*\";inherits:false}@property --tw-backdrop-opacity{syntax:\"*\";inherits:false}@property --tw-backdrop-saturate{syntax:\"*\";inherits:false}@property --tw-backdrop-sepia{syntax:\"*\";inherits:false}@property --tw-duration{syntax:\"*\";inherits:false}@property --tw-contain-size{syntax:\"*\";inherits:false}@property --tw-contain-layout{syntax:\"*\";inherits:false}@property --tw-contain-paint{syntax:\"*\";inherits:false}@property --tw-contain-style{syntax:\"*\";inherits:false}@keyframes spin{to{transform:rotate(360deg)}}");
function Me(e) {
	if (e && typeof CSSPropertyRule < "u" && window.CSS?.registerProperty) {
		for (let t of e.cssRules) if (t instanceof CSSPropertyRule) try {
			CSS.registerProperty({
				name: t.name,
				syntax: t.syntax,
				inherits: t.inherits,
				initialValue: t.initialValue ?? void 0
			});
		} catch {}
	}
}
Me(je.styleSheet);
var I = class extends Ae {
	static styles = [je];
}, L = {
	primary: "bg-primary text-surface border border-primary hover:bg-primary-hover hover:border-primary-hover",
	secondary: "bg-surface text-text border border-border hover:bg-muted/10",
	success: "bg-success text-white border border-success hover:bg-success/90",
	warning: "bg-warning text-white border border-warning hover:bg-warning/90",
	danger: "bg-danger text-white border border-danger hover:bg-danger/90",
	info: "bg-info text-white border border-info hover:bg-info/90",
	dark: "bg-slate-900 text-white border border-slate-700 hover:bg-slate-800",
	light: "bg-white text-slate-900 border border-slate-200 hover:bg-slate-100",
	ghost: "bg-transparent text-text border border-transparent hover:bg-muted/10"
}, Ne = {
	primary: "bg-transparent text-primary border border-primary hover:bg-primary/10",
	secondary: "bg-transparent text-muted border border-muted hover:bg-muted/10",
	success: "bg-transparent text-success border border-success hover:bg-success/10",
	warning: "bg-transparent text-warning border border-warning hover:bg-warning/10",
	danger: "bg-transparent text-danger border border-danger hover:bg-danger/10",
	info: "bg-transparent text-info border border-info hover:bg-info/10",
	dark: "bg-transparent text-slate-900 border border-slate-900 hover:bg-slate-900/10",
	light: "bg-transparent text-white border border-white hover:bg-white/10",
	ghost: L.ghost
}, Pe = "inline-flex items-center justify-center whitespace-nowrap font-medium cursor-pointer select-none transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary disabled:cursor-not-allowed disabled:opacity-50", R = {
	sm: "px-3 py-1.5 text-sm gap-1.5",
	md: "px-4 py-2 text-sm gap-2",
	lg: "px-6 py-3 text-base gap-2"
}, Fe = class extends I {
	static formAssociated = !0;
	static shadowRootOptions = {
		...I.shadowRootOptions,
		delegatesFocus: !0
	};
	static styles = [...I.styles, o`
      :host {
        display: inline-block;
        vertical-align: middle;
      }
      ::slotted(svg) {
        transition: transform 200ms ease-out;
      }
      :host([icon-animation='slide-right']:not([disabled]):not([loading]):hover) ::slotted(svg) {
        transform: translateX(3px);
      }
      :host([icon-animation='slide-left']:not([disabled]):not([loading]):hover) ::slotted(svg) {
        transform: translateX(-3px);
      }
      :host([icon-animation='rotate']:not([disabled]):not([loading]):hover) ::slotted(svg) {
        transform: rotate(90deg);
      }
      :host([icon-animation='ring']:not([disabled]):not([loading]):hover) ::slotted(svg) {
        transform-origin: top center;
        animation: ui-button-ring 500ms ease-in-out;
      }
      :host([icon-animation='pulse']:not([disabled]):not([loading]):hover) ::slotted(svg) {
        animation: ui-button-pulse 400ms ease-in-out;
      }
      @keyframes ui-button-ring {
        25% { transform: rotate(15deg); }
        50% { transform: rotate(-12deg); }
        75% { transform: rotate(6deg); }
      }
      @keyframes ui-button-pulse {
        50% { transform: scale(1.2); }
      }
      @media (prefers-reduced-motion: reduce) {
        ::slotted(svg) {
          transition: none;
          animation: none !important;
          transform: none !important;
        }
      }
    `];
	static properties = {
		variant: {
			type: String,
			reflect: !0
		},
		outline: {
			type: Boolean,
			reflect: !0
		},
		iconAnimation: {
			type: String,
			reflect: !0,
			attribute: "icon-animation"
		},
		size: {
			type: String,
			reflect: !0
		},
		disabled: {
			type: Boolean,
			reflect: !0
		},
		loading: {
			type: Boolean,
			reflect: !0
		},
		type: {
			type: String,
			reflect: !0
		}
	};
	#e = this.attachInternals();
	constructor() {
		super(), this.variant = "primary", this.outline = !1, this.size = "md", this.disabled = !1, this.loading = !1, this.type = "button", this.addEventListener("click", this.#t, { capture: !0 });
	}
	#t = (e) => {
		if (this.disabled || this.loading) {
			e.preventDefault(), e.stopImmediatePropagation();
			return;
		}
		let t = this.#e.form;
		t && (this.type === "submit" ? t.requestSubmit() : this.type === "reset" && t.reset());
	};
	render() {
		let e = this.disabled || this.loading;
		return A`
      <button
        part="button"
        type="button"
        class="${Pe} w-full rounded-ui ${(this.outline ? Ne : L)[this.variant] ?? L.primary} ${R[this.size] ?? R.md}"
        ?disabled=${e}
        aria-busy=${this.loading ? "true" : N}
      >
        ${this.loading ? A`<svg
              part="spinner"
              class="size-4 animate-spin motion-reduce:animate-none"
              viewBox="0 0 24 24"
              fill="none"
              aria-hidden="true"
            >
              <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" class="opacity-25"></circle>
              <path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="4" stroke-linecap="round"></path>
            </svg>` : N}
        <slot></slot>
      </button>
    `;
	}
};
customElements.get("ui-button") || customElements.define("ui-button", Fe);
// src/popup.js
function Ie(e, t, { matchWidth: n = !0, align: r = "start" } = {}) {
	let i = () => {
		let i = t.getBoundingClientRect();
		n ? e.style.width = `${i.width}px` : e.style.minWidth = `${i.width}px`;
		let a = e.offsetHeight, o = window.innerHeight - i.bottom - 4, s = o < a && i.top - 4 > o ? i.top - 4 - a : i.bottom + 4, c = Math.max(4, Math.min(r === "end" ? i.right - e.offsetWidth : i.left, window.innerWidth - e.offsetWidth - 4));
		e.style.top = `${s}px`, e.style.left = `${c}px`;
	};
	return e.matches(":popover-open") || e.showPopover(), i(), window.addEventListener("scroll", i, {
		capture: !0,
		passive: !0
	}), window.addEventListener("resize", i, { passive: !0 }), () => {
		window.removeEventListener("scroll", i, { capture: !0 }), window.removeEventListener("resize", i), e.matches(":popover-open") && e.hidePopover();
	};
}
var Le = "fixed inset-auto m-0 rounded-ui border border-border bg-surface p-2 text-text shadow-lg", Re = class extends I {
	static styles = [...I.styles, o`
      :host {
        /* Flex so a slotted trigger stretches to its row's height. */
        display: inline-flex;
        position: relative;
        vertical-align: middle;
      }
    `];
	static properties = {
		open: {
			type: Boolean,
			reflect: !0
		},
		align: {
			type: String,
			reflect: !0
		}
	};
	constructor() {
		super(), this.open = !1, this.align = "start", this.addEventListener("click", this.#s), this.addEventListener("keydown", this.#c);
	}
	#e = null;
	disconnectedCallback() {
		super.disconnectedCallback(), document.removeEventListener("pointerdown", this.#o), this.#e?.(), this.#e = null;
	}
	get #t() {
		return ((this.renderRoot?.querySelector("slot:not([name])"))?.assignedElements({ flatten: !0 }) ?? []).filter((e) => e.localName === "ui-menu-item" && !e.hasAttribute("disabled"));
	}
	get #n() {
		return (this.renderRoot?.querySelector("slot[name=\"trigger\"]"))?.assignedElements({ flatten: !0 })[0];
	}
	#r(e, t = !1) {
		this.open !== e && (this.open = e, e ? document.addEventListener("pointerdown", this.#o) : document.removeEventListener("pointerdown", this.#o), !e && t && this.#n?.focus(), this.dispatchEvent(new CustomEvent("toggle", {
			detail: { open: e },
			bubbles: !0,
			composed: !0
		})));
	}
	async #i(e) {
		await this.updateComplete;
		let t = this.#t;
		t.length && t[(e + t.length) % t.length].focus();
	}
	#a(e) {
		this.#r(!1, !0), this.dispatchEvent(new CustomEvent("select", {
			detail: {
				value: e.getAttribute("value") ?? e.textContent?.trim(),
				item: e
			},
			bubbles: !0,
			composed: !0
		}));
	}
	#o = (e) => {
		e.composedPath().includes(this) || this.#r(!1);
	};
	#s = (e) => {
		e.stopPropagation();
		let t = e.composedPath(), n = this.#n;
		if (n && t.includes(n)) {
			this.#r(!this.open), this.open && e.detail === 0 && this.#i(0);
			return;
		}
		let r = this.#t.find((e) => t.includes(e));
		r && this.#a(r);
	};
	#c = (e) => {
		let t = e.composedPath(), n = this.#n;
		if (n && t.includes(n)) {
			e.key === "ArrowDown" ? (e.preventDefault(), this.#r(!0), this.#i(0)) : e.key === "ArrowUp" ? (e.preventDefault(), this.#r(!0), this.#i(-1)) : e.key === "Escape" && this.#r(!1);
			return;
		}
		if (!this.open) return;
		let r = this.#t, i = r.findIndex((e) => t.includes(e));
		switch (e.key) {
			case "ArrowDown":
				e.preventDefault(), this.#i(i + 1);
				break;
			case "ArrowUp":
				e.preventDefault(), this.#i(i - 1);
				break;
			case "Home":
				e.preventDefault(), this.#i(0);
				break;
			case "End":
				e.preventDefault(), this.#i(-1);
				break;
			case "Enter":
			case " ":
				e.preventDefault(), i >= 0 && this.#a(r[i]);
				break;
			case "Escape":
				e.preventDefault(), this.#r(!1, !0);
				break;
			case "Tab": this.#r(!1);
		}
	};
	#l() {
		let e = this.#n;
		e && (e.setAttribute("aria-haspopup", "menu"), e.setAttribute("aria-expanded", String(this.open)));
	}
	updated(e) {
		if (!e.has("open")) return;
		this.#l();
		let t = this.renderRoot.querySelector("[part=menu]");
		this.open ? this.#e ??= Ie(t, this, {
			matchWidth: !1,
			align: this.align === "end" ? "end" : "start"
		}) : (this.#e?.(), this.#e = null);
	}
	render() {
		return A`
      <slot name="trigger" @slotchange=${this.#l}></slot>
      <div
        part="menu"
        role="menu"
        popover="manual"
        class="fixed inset-auto m-0 rounded-ui border border-border bg-surface py-1 text-text shadow-lg"
      >
        <div class="min-w-48"><slot></slot></div>
      </div>
    `;
	}
};
customElements.get("ui-menu") || customElements.define("ui-menu", Re);
// src/components/menu/menu-item.js
var ze = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
        outline: none;
      }
      :host(:focus-visible) [part='item'] {
        outline: 2px solid var(--color-primary);
        outline-offset: -2px;
      }
      ::slotted(svg) {
        width: 1.125rem;
        height: 1.125rem;
      }
    `];
	static properties = {
		value: {
			type: String,
			reflect: !0
		},
		disabled: {
			type: Boolean,
			reflect: !0
		},
		_hasIcon: { state: !0 }
	};
	#e = this.attachInternals();
	constructor() {
		super(), this.disabled = !1, this._hasIcon = !1, this.#e.role = "menuitem";
	}
	connectedCallback() {
		super.connectedCallback(), this.hasAttribute("tabindex") || (this.tabIndex = -1);
	}
	updated(e) {
		e.has("disabled") && (this.#e.ariaDisabled = String(this.disabled));
	}
	render() {
		return A`
      <div
        part="item"
        class="flex items-center gap-3 px-4 py-2 text-sm text-text select-none transition-colors motion-reduce:transition-none ${this.disabled ? "cursor-not-allowed opacity-50" : "cursor-pointer hover:bg-muted/10"}"
      >
        <span part="icon" class="inline-flex text-primary" ?hidden=${!this._hasIcon}>
          <slot name="icon" @slotchange=${(e) => this._hasIcon = e.target.assignedElements().length > 0}></slot>
        </span>
        <slot></slot>
      </div>
    `;
	}
};
customElements.get("ui-menu-item") || customElements.define("ui-menu-item", ze);
// src/components/split-button/split-button.js
var Be = {
	sm: "px-2 py-1.5 text-sm",
	md: "px-2.5 py-2 text-sm",
	lg: "px-3 py-3 text-base"
}, Ve = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: inline-block;
        vertical-align: middle;
      }
    `];
	static properties = {
		variant: {
			type: String,
			reflect: !0
		},
		outline: {
			type: Boolean,
			reflect: !0
		},
		size: {
			type: String,
			reflect: !0
		},
		disabled: {
			type: Boolean,
			reflect: !0
		},
		align: {
			type: String,
			reflect: !0
		},
		menuLabel: {
			type: String,
			reflect: !0,
			attribute: "menu-label"
		}
	};
	constructor() {
		super(), this.variant = "primary", this.outline = !1, this.size = "md", this.disabled = !1, this.align = "end", this.menuLabel = "More options";
	}
	render() {
		let e = (this.outline ? Ne : L)[this.variant] ?? L.primary;
		return A`
      <div class="inline-flex">
        <button
          part="button"
          type="button"
          class="${Pe} rounded-l-ui ${e} ${R[this.size] ?? R.md}"
          ?disabled=${this.disabled}
        >
          <slot name="label"></slot>
        </button>
        <ui-menu align=${this.align} exportparts="menu">
          <button
            slot="trigger"
            part="toggle"
            type="button"
            aria-label=${this.menuLabel}
            class="${Pe} -ml-px rounded-r-ui ${e} ${this.outline ? "" : "border-l-white/30"} ${Be[this.size] ?? Be.md}"
            ?disabled=${this.disabled}
          >
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round"></path>
            </svg>
          </button>
          <slot></slot>
        </ui-menu>
      </div>
    `;
	}
};
customElements.get("ui-split-button") || customElements.define("ui-split-button", Ve);
// src/components/card/card.js
var He = {
	default: "bg-surface text-text border-border",
	soft: "bg-primary/10 text-text border-primary/20",
	primary: "bg-primary text-surface border-primary",
	gradient: "bg-linear-to-br from-primary to-info text-surface border-transparent",
	danger: "bg-surface text-text border-danger/40"
}, Ue = {
	default: "",
	danger: "",
	soft: "text-primary",
	primary: "",
	gradient: ""
}, We = {
	primary: "bg-primary text-surface",
	success: "bg-success text-white",
	warning: "bg-warning text-white",
	danger: "bg-danger text-white",
	info: "bg-info text-white"
}, Ge = {
	primary: "text-primary bg-primary/15",
	success: "text-success bg-success/15",
	warning: "text-warning bg-warning/15",
	danger: "text-danger bg-danger/15",
	info: "text-info bg-info/15"
}, Ke = "text-surface/40 bg-surface/15", qe = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
      ::slotted(p) {
        margin: 0;
        color: var(--color-muted);
      }
      :host([tone='primary']) ::slotted(p),
      :host([tone='gradient']) ::slotted(p) {
        color: var(--color-surface);
        opacity: 0.9;
      }
      ::slotted([slot='cover']) {
        display: block;
        width: 100%;
        object-fit: cover;
      }
      ::slotted([slot='decoration']) {
        width: 4rem;
        height: 4rem;
      }
    `];
	static properties = {
		tone: {
			type: String,
			reflect: !0
		},
		ribbonTone: {
			type: String,
			reflect: !0,
			attribute: "ribbon-tone"
		},
		decorationTone: {
			type: String,
			reflect: !0,
			attribute: "decoration-tone"
		},
		progress: {
			type: Number,
			reflect: !0
		},
		progressLabel: {
			type: String,
			reflect: !0,
			attribute: "progress-label"
		},
		stacked: {
			type: Boolean,
			reflect: !0
		},
		_has: { state: !0 }
	};
	constructor() {
		super(), this.tone = "default", this.ribbonTone = "warning", this.decorationTone = "primary", this.progress = void 0, this.progressLabel = "Progress", this.stacked = !1, this._has = {
			heading: !1,
			ribbon: !1,
			decoration: !1,
			media: !1,
			cover: !1
		};
	}
	#e = (e) => {
		this._has = {
			...this._has,
			[e.target.name]: e.target.assignedNodes().length > 0
		};
	};
	render() {
		let e = He[this.tone] ? this.tone : "default", t = e === "primary" || e === "gradient", n = this.progress == null || Number.isNaN(this.progress) ? null : Math.min(100, Math.max(0, this.progress));
		return A`
      <div class="relative isolate h-full">
        ${this.stacked ? A`<div aria-hidden="true" class="absolute inset-x-3 -top-1.5 bottom-3 -z-10 rounded-ui border ${He[e]}"></div>` : N}
        <div part="card" class="relative flex h-full flex-col rounded-ui border ${He[e]}">
          <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden rounded-[inherit]" ?hidden=${!this._has.decoration}>
            <div
              part="decoration"
              class="absolute -top-8 -right-8 flex size-32 items-center justify-center rounded-full ${t ? Ke : Ge[this.decorationTone] ?? Ge.primary}"
            >
              <slot name="decoration" @slotchange=${this.#e}></slot>
            </div>
          </div>
          <div
            part="ribbon"
            class="absolute -top-1.5 right-4 inline-flex h-10 min-w-10 items-center justify-center rounded-ui px-2 text-xs font-bold uppercase shadow-sm ${We[this.ribbonTone] ?? We.warning}"
            ?hidden=${!this._has.ribbon}
          >
            <slot name="ribbon" @slotchange=${this.#e}></slot>
          </div>
          <div part="cover" class="relative overflow-hidden rounded-t-[inherit]" ?hidden=${!this._has.cover}>
            <slot name="cover" @slotchange=${this.#e}></slot>
          </div>
          <div class="relative flex flex-1 flex-col gap-4 p-6">
            <div part="heading" class="pr-10 text-lg font-semibold ${Ue[e]}" ?hidden=${!this._has.heading}>
              <slot name="heading" @slotchange=${this.#e}></slot>
            </div>
            <slot></slot>
          </div>
          <div part="media" class="relative overflow-hidden rounded-b-[inherit]" ?hidden=${!this._has.media}>
            <slot name="media" @slotchange=${this.#e}></slot>
          </div>
          ${n === null ? N : A`<div
                part="progress"
                role="progressbar"
                aria-label=${this.progressLabel}
                aria-valuemin="0"
                aria-valuemax="100"
                aria-valuenow=${n}
                class="absolute inset-x-0 bottom-0 h-1 overflow-hidden rounded-b-ui bg-muted/20"
              >
                <div class="h-full bg-primary transition-[width] duration-300 motion-reduce:transition-none" style="width: ${n}%"></div>
              </div>`}
        </div>
      </div>
    `;
	}
};
customElements.get("ui-card") || customElements.define("ui-card", qe);
// src/components/trend/trend.js
var Je = {
	up: "text-success",
	down: "text-danger",
	flat: "opacity-70"
}, Ye = {
	up: "bg-success/10",
	down: "bg-danger/10",
	flat: "bg-muted/10"
}, Xe = {
	up: j`<path d="M12 19V5M5 12l7-7 7 7" />`,
	down: j`<path d="M12 5v14M19 12l-7 7-7-7" />`,
	flat: j`<path d="M5 12h14" />`
}, Ze = {
	up: "increase",
	down: "decrease",
	flat: "no change"
}, Qe = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: inline-flex;
        vertical-align: baseline;
      }
    `];
	static properties = {
		value: {
			type: String,
			reflect: !0
		},
		direction: {
			type: String,
			reflect: !0
		},
		pill: {
			type: Boolean,
			reflect: !0
		}
	};
	constructor() {
		super(), this.value = "", this.direction = void 0, this.pill = !1;
	}
	get resolvedDirection() {
		if (this.direction && this.direction in Je) return this.direction;
		let e = (this.value ?? "").trim();
		return /^[-−]/.test(e) ? "down" : /^[+]?0+(?:[.,]0+)?(?![\d.,])/.test(e) ? "flat" : "up";
	}
	render() {
		let e = this.resolvedDirection;
		return A`
      <span
        part="trend"
        class="inline-flex items-center gap-1 font-medium tabular-nums ${Je[e]} ${this.pill ? `rounded-full px-3 py-1 ${Ye[e]}` : ""}"
      >
        ${this.pill ? this.#e(e) : ""}
        <span>${this.value}</span>
        ${this.pill ? "" : this.#e(e)}
        <span class="sr-only">${Ze[e]}</span>
      </span>
    `;
	}
	#e(e) {
		return A`<svg
      part="arrow"
      class="size-[1em]"
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      stroke-width="2"
      stroke-linecap="round"
      stroke-linejoin="round"
      aria-hidden="true"
    >
      ${Xe[e]}
    </svg>`;
	}
};
customElements.get("ui-trend") || customElements.define("ui-trend", Qe);
// src/components/stat/stat.js
var $e = {
	sm: "text-xl",
	md: "text-3xl",
	lg: "text-5xl",
	xl: "text-7xl"
}, et = {
	primary: "text-primary bg-primary/10 border-primary/20",
	success: "text-success bg-success/10 border-success/20",
	warning: "text-warning bg-warning/10 border-warning/20",
	danger: "text-danger bg-danger/10 border-danger/20",
	info: "text-info bg-info/10 border-info/20",
	neutral: "text-muted bg-muted/10 border-muted/20"
}, tt = {
	start: "items-start text-left",
	center: "items-center text-center"
}, nt = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
    `];
	static properties = {
		label: {
			type: String,
			reflect: !0
		},
		value: {
			type: String,
			reflect: !0
		},
		delta: {
			type: String,
			reflect: !0
		},
		direction: {
			type: String,
			reflect: !0
		},
		caption: {
			type: String,
			reflect: !0
		},
		size: {
			type: String,
			reflect: !0
		},
		align: {
			type: String,
			reflect: !0
		},
		labelBelow: {
			type: Boolean,
			reflect: !0,
			attribute: "label-below"
		},
		trendPill: {
			type: Boolean,
			reflect: !0,
			attribute: "trend-pill"
		},
		iconTone: {
			type: String,
			reflect: !0,
			attribute: "icon-tone"
		},
		_hasIcon: { state: !0 },
		_hasAction: { state: !0 }
	};
	constructor() {
		super(), this.label = "", this.value = "", this.delta = "", this.caption = "", this.size = "md", this.align = "start", this.labelBelow = !1, this.trendPill = !1, this.iconTone = "primary", this._hasIcon = !1, this._hasAction = !1;
	}
	render() {
		let e = this.delta ? A`<ui-trend value=${this.delta} direction=${this.direction ?? N} ?pill=${this.trendPill}></ui-trend>` : N, t = this.label ? A`<div part="label" class="text-sm font-semibold uppercase tracking-wide opacity-70">${this.label}</div>` : N, n = !this._hasIcon && !this.trendPill;
		return A`
      <div class="flex flex-col gap-4 ${tt[this.align] ?? tt.start}">
        <div class="flex w-full items-start gap-4 ${this.align === "center" ? "justify-center" : ""}">
          <span
            part="icon"
            class="inline-flex size-12 shrink-0 items-center justify-center rounded-ui border ${et[this.iconTone] ?? et.primary}"
            ?hidden=${!this._hasIcon}
          >
            <slot name="icon" @slotchange=${(e) => this._hasIcon = e.target.assignedElements().length > 0}></slot>
          </span>
          <div class="flex min-w-0 flex-1 flex-col gap-1 ${tt[this.align] ?? tt.start}">
            <div class="flex w-full items-start justify-between gap-4" ?hidden=${!this._hasAction && (this.labelBelow || !this.label)}>
              ${this.labelBelow ? A`<span></span>` : t}
              <slot name="action" @slotchange=${(e) => this._hasAction = e.target.assignedElements().length > 0}></slot>
            </div>
            <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
              <span part="value" class="font-bold tracking-tight tabular-nums ${$e[this.size] ?? $e.md}"
                >${this.value}</span
              >
              ${n ? e : N}
            </div>
            ${this.labelBelow ? t : N}
            ${this.caption || this.trendPill ? A`<div class="flex flex-wrap items-center gap-3">
                  ${this.trendPill ? e : N}
                  ${this.caption ? A`<p part="caption" class="m-0 opacity-70">${this.caption}</p>` : N}
                </div>` : N}
          </div>
          ${this._hasIcon && !this.trendPill ? A`<div class="self-center">${e}</div>` : N}
        </div>
        <div class="w-full empty:hidden"><slot></slot></div>
      </div>
    `;
	}
};
customElements.get("ui-stat") || customElements.define("ui-stat", nt);
// src/palette.js
var rt = [
	"var(--color-primary)",
	"var(--color-info)",
	"var(--color-success)",
	"var(--color-warning)",
	"var(--color-danger)",
	"var(--color-muted)"
], z = (e, t) => e.color ?? rt[t % rt.length], B = (e, t = 0, n = 100) => Math.min(n, Math.max(t, Number(e) || 0));
function it(e, t, n = 6) {
	let r = t - e;
	if (!(r > 0)) return [e, e + 1];
	let i = r / n, a = 10 ** Math.floor(Math.log10(i)), o = [
		1,
		2,
		5,
		10
	].map((e) => e * a).find((e) => e >= i), s = [];
	for (let n = e; n < t + o && (s.push(Number(n.toPrecision(12))), !(n >= t)); n += o);
	return s;
}
var V = (e, t = "justify-center") => A`<ul part="legend" class="m-0 flex list-none flex-wrap items-center gap-x-5 gap-y-2 p-0 text-sm ${t}" aria-hidden="true">
    ${e.map((e) => A`<li class="flex items-center gap-2">
        <span class="size-2.5 shrink-0 rounded-full" style="background: ${e.color}"></span>${e.label}
      </li>`)}
  </ul>`, at = {
	sm: "h-1.5",
	md: "h-3"
}, ot = {
	primary: "bg-primary",
	success: "bg-success",
	warning: "bg-warning",
	danger: "bg-danger",
	info: "bg-info",
	gradient: "bg-linear-to-r from-primary to-info"
}, st = {
	stacked: "grid grid-cols-[1fr_auto] items-center gap-x-4 gap-y-2",
	inline: "grid grid-cols-[auto_1fr_auto] items-center gap-x-6"
}, ct = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
    `];
	static properties = {
		value: {
			type: Number,
			reflect: !0
		},
		max: {
			type: Number,
			reflect: !0
		},
		label: {
			type: String,
			reflect: !0
		},
		showValue: {
			type: Boolean,
			reflect: !0,
			attribute: "show-value"
		},
		layout: {
			type: String,
			reflect: !0
		},
		size: {
			type: String,
			reflect: !0
		},
		tone: {
			type: String,
			reflect: !0
		}
	};
	constructor() {
		super(), this.value = 0, this.max = 100, this.label = "", this.showValue = !1, this.layout = "stacked", this.size = "sm", this.tone = "primary";
	}
	render() {
		let e = Math.round(B(this.value / (this.max || 100) * 100)), t = this.layout === "inline", n = this.label ? A`<span part="label">${this.label}</span>` : N, r = A`<span part="end" class="font-semibold tabular-nums"
      ><slot name="end">${this.showValue ? `${e}%` : N}</slot></span
    >`, i = A`<div
      part="track"
      role="progressbar"
      aria-label=${this.label || "Progress"}
      aria-valuemin="0"
      aria-valuemax="100"
      aria-valuenow=${e}
      class="w-full overflow-hidden rounded-full bg-muted/20 ${at[this.size] ?? at.sm} ${t ? "" : "col-span-2"}"
    >
      <div
        part="bar"
        class="h-full rounded-full transition-[width] duration-500 motion-reduce:transition-none ${ot[this.tone] ?? ot.primary}"
        style="width: ${e}%"
      ></div>
    </div>`;
		return A`<div class=${st[t ? "inline" : "stacked"]}>
      ${t ? A`${n}${i}${r}` : A`${n || A`<span></span>`}${r}${i}`}
    </div>`;
	}
};
customElements.get("ui-progress") || customElements.define("ui-progress", ct);
// src/components/progress-ring/progress-ring.js
var lt = {
	full: {
		span: 100,
		rotate: -90
	},
	gauge: {
		span: 75,
		rotate: 135
	}
}, ut = {
	primary: "stroke-primary",
	success: "stroke-success",
	warning: "stroke-warning",
	danger: "stroke-danger",
	info: "stroke-info"
}, dt = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: inline-block;
        vertical-align: middle;
      }
    `];
	static properties = {
		value: {
			type: Number,
			reflect: !0
		},
		arc: {
			type: String,
			reflect: !0
		},
		thickness: {
			type: Number,
			reflect: !0
		},
		tone: {
			type: String,
			reflect: !0
		},
		gradient: {
			type: Boolean,
			reflect: !0
		},
		label: {
			type: String,
			reflect: !0
		}
	};
	constructor() {
		super(), this.value = 0, this.arc = "full", this.thickness = 8, this.tone = "primary", this.gradient = !1, this.label = "Progress";
	}
	render() {
		let e = Math.round(B(this.value)), { span: t, rotate: n } = lt[this.arc] ?? lt.full, r = B(this.thickness, 1, 30), i = 50 - r / 2;
		return A`
      <div
        part="chart"
        role="progressbar"
        aria-label=${this.label}
        aria-valuemin="0"
        aria-valuemax="100"
        aria-valuenow=${e}
        class="relative aspect-square w-40"
      >
        <svg viewBox="0 0 100 100" class="block size-full" aria-hidden="true">
          <defs>
            <linearGradient id="g" x1="1" y1="0" x2="0" y2="1">
              <stop offset="0" stop-color="var(--color-primary)"></stop>
              <stop offset="1" stop-color="var(--color-info)"></stop>
            </linearGradient>
          </defs>
          <circle
            part="track"
            class="stroke-muted/20"
            cx="50"
            cy="50"
            r=${i}
            fill="none"
            stroke-width=${r}
            stroke-linecap="round"
            pathLength="100"
            stroke-dasharray="${t} 100"
            transform="rotate(${n} 50 50)"
          ></circle>
          ${e > 0 ? j`<circle
                part="arc"
                class="transition-[stroke-dasharray] duration-500 motion-reduce:transition-none ${this.gradient ? "" : ut[this.tone] ?? ut.primary}"
                stroke=${this.gradient ? "url(#g)" : N}
                cx="50"
                cy="50"
                r=${i}
                fill="none"
                stroke-width=${r}
                stroke-linecap="round"
                pathLength="100"
                stroke-dasharray="${t * e / 100} 100"
                transform="rotate(${n} 50 50)"
              ></circle>` : N}
        </svg>
        <div part="center" class="absolute inset-0 flex flex-col items-center justify-center text-center">
          <slot><span class="text-3xl font-bold tabular-nums">${e}%</span></slot>
        </div>
      </div>
    `;
	}
};
customElements.get("ui-progress-ring") || customElements.define("ui-progress-ring", dt);
// src/components/donut/donut.js
var ft = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
    `];
	static properties = {
		segments: { type: Array },
		thickness: {
			type: Number,
			reflect: !0
		},
		gap: {
			type: Number,
			reflect: !0
		},
		legend: {
			type: Boolean,
			reflect: !0
		},
		legendPosition: {
			type: String,
			reflect: !0,
			attribute: "legend-position"
		},
		label: {
			type: String,
			reflect: !0
		}
	};
	constructor() {
		super(), this.segments = [], this.thickness = 14, this.gap = 2, this.legend = !1, this.legendPosition = "side", this.label = "Chart";
	}
	render() {
		let e = Array.isArray(this.segments) ? this.segments.filter((e) => Number(e.value) > 0) : [], t = e.reduce((e, t) => e + Number(t.value), 0) || 1, n = (e) => Math.round(Number(e.value) / t * 100), r = e.length > 1 ? this.gap : 0, i = 50 - this.thickness / 2, a = 0, o = e.map((e, n) => {
			let o = Number(e.value) / t * 100, s = j`<circle
        cx="50" cy="50" r=${i} fill="none" stroke=${z(e, n)} stroke-width=${this.thickness}
        pathLength="100" stroke-dasharray="${Math.max(0, o - r)} 100" stroke-dashoffset=${-a}
        transform="rotate(-90 50 50)"
      ></circle>`;
			return a += o, s;
		}), s = e.map((e) => `${e.label} ${n(e)}%`).join(", "), c = this.legendPosition === "bottom";
		return A`
      <div class="flex items-center gap-8 ${c ? "flex-col" : "flex-wrap"}">
        <div part="chart" role="img" aria-label="${this.label}: ${s}" class="relative aspect-square w-40 shrink-0">
          <svg viewBox="0 0 100 100" class="block size-full" aria-hidden="true">${o}</svg>
          <div part="center" class="absolute inset-0 flex flex-col items-center justify-center text-center">
            <slot></slot>
          </div>
        </div>
        ${this.legend && c ? V(e.map((e, t) => ({
			label: e.label,
			color: z(e, t)
		}))) : N}
        ${this.legend && !c ? A`<ul part="legend" class="m-0 flex min-w-40 flex-1 list-none flex-col gap-3 p-0" aria-hidden="true">
              ${e.map((e, t) => A`<li class="flex items-center gap-3">
                  <span class="size-3 shrink-0 rounded-sm" style="background: ${z(e, t)}"></span>
                  <span class="flex-1">${e.label}</span>
                  <span class="font-semibold tabular-nums">${n(e)}%</span>
                </li>`)}
            </ul>` : N}
      </div>
    `;
	}
};
customElements.get("ui-donut") || customElements.define("ui-donut", ft);
// src/components/segment-bar/segment-bar.js
var pt = {
	md: "h-2.5 gap-0.5 rounded-full",
	lg: "h-10 rounded-ui"
}, mt = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
    `];
	static properties = {
		segments: { type: Array },
		size: {
			type: String,
			reflect: !0
		},
		legend: {
			type: String,
			reflect: !0
		},
		label: {
			type: String,
			reflect: !0
		}
	};
	constructor() {
		super(), this.segments = [], this.size = "md", this.legend = "inline", this.label = "Breakdown";
	}
	render() {
		let e = Array.isArray(this.segments) ? this.segments : [], t = e.reduce((e, t) => e + Math.max(0, Number(t.value) || 0), 0) || 1, n = (e) => Math.round(Math.max(0, Number(e.value) || 0) / t * 100), r = (e) => e.display ?? Number(e.value).toLocaleString(), i = this.size === "lg", a = e.map((e) => `${e.label} ${r(e)} (${n(e)}%)`).join(", ");
		return A`
      <div class="flex flex-col gap-5">
        <div part="bar" role="img" aria-label="${this.label}: ${a}" class="flex w-full overflow-hidden ${pt[i ? "lg" : "md"]}">
          ${e.map((e, t) => A`<div
              class="flex min-w-0 items-center justify-center text-sm font-bold text-white"
              style="flex: ${Math.max(0, Number(e.value) || 0)} 1 0; background: ${z(e, t)}"
            >
              ${i && n(e) >= 8 ? `${n(e)}%` : N}
            </div>`)}
        </div>
        ${this.#e(e, n, r)}
      </div>
    `;
	}
	#e(e, t, n) {
		return this.legend === "none" ? N : this.legend === "columns" ? A`<div part="legend" class="grid grid-flow-col auto-cols-fr gap-5" aria-hidden="true">
        ${e.map((e, r) => A`<div class="flex flex-col gap-1 border-b-4 pb-1.5" style="border-color: ${z(e, r)}">
            <span class="text-sm font-semibold uppercase opacity-70">${e.label}</span>
            <span class="flex items-baseline justify-between gap-2">
              <span class="text-lg font-bold tabular-nums">${n(e)}</span>
              <span class="font-bold tabular-nums" style="color: ${z(e, r)}">${t(e)}%</span>
            </span>
          </div>`)}
      </div>` : A`<ul part="legend" class="m-0 flex list-none flex-wrap gap-x-6 gap-y-2 p-0" aria-hidden="true">
      ${e.map((e, t) => A`<li class="flex items-center gap-2">
          <span class="size-2.5 rounded-full" style="background: ${z(e, t)}"></span>
          <span class="font-semibold">${e.label}</span>
          <span class="opacity-70 tabular-nums">${n(e)}</span>
        </li>`)}
    </ul>`;
	}
};
customElements.get("ui-segment-bar") || customElements.define("ui-segment-bar", mt);
// src/components/sparkline/sparkline.js
var H = 100, U = 40, ht = {
	primary: "stroke-primary",
	success: "stroke-success",
	warning: "stroke-warning",
	danger: "stroke-danger",
	info: "stroke-info"
}, gt = {
	primary: "fill-primary",
	success: "fill-success",
	warning: "fill-warning",
	danger: "fill-danger",
	info: "fill-info"
}, _t = {
	primary: "fill-primary/15",
	success: "fill-success/15",
	warning: "fill-warning/15",
	danger: "fill-danger/15",
	info: "fill-info/15"
};
function vt(e) {
	if (e.length < 2) return e.length ? `M${e[0][0]},${e[0][1]}` : "";
	let t = `M${e[0][0]},${e[0][1]}`;
	for (let n = 0; n < e.length - 1; n++) {
		let [r, i, a, o] = [
			e[n - 1] ?? e[n],
			e[n],
			e[n + 1],
			e[n + 2] ?? e[n + 1]
		], s = [i[0] + (a[0] - r[0]) / 6, i[1] + (a[1] - r[1]) / 6], c = [a[0] - (o[0] - i[0]) / 6, a[1] - (o[1] - i[1]) / 6];
		t += ` C${s[0]},${s[1]} ${c[0]},${c[1]} ${a[0]},${a[1]}`;
	}
	return t;
}
var yt = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
        height: 4rem;
      }
    `];
	static properties = {
		values: { type: Array },
		compare: { type: Array },
		type: {
			type: String,
			reflect: !0
		},
		tone: {
			type: String,
			reflect: !0
		},
		label: {
			type: String,
			reflect: !0
		}
	};
	constructor() {
		super(), this.values = [], this.compare = [], this.type = "line", this.tone = "primary", this.label = "Trend";
	}
	render() {
		let e = (Array.isArray(this.values) ? this.values : []).map(Number).filter(Number.isFinite), t = (Array.isArray(this.compare) ? this.compare : []).map(Number).filter(Number.isFinite), n = ht[this.tone] ? this.tone : "primary", r = this.type === "bar", i = [...e, ...t], a = i.length ? Math.max(...i) : 1, o = r ? Math.min(0, ...i) : i.length ? Math.min(...i) : 0, s = a - o || 1, c = (e) => r ? U - (e - o) / s * U : 38 - (e - o) / s * 36, l = (e) => e.map((t, n) => [e.length > 1 ? n / (e.length - 1) * H : H / 2, c(t)]), u = N;
		if (r) {
			let t = H / Math.max(1, e.length);
			u = e.map((e, r) => j`<rect class=${gt[n]} x=${r * t + t * .2} width=${t * .6} y=${c(e)} height=${U - c(e)}></rect>`);
		} else if (e.length) {
			let t = vt(l(e));
			u = j`
        ${this.type === "area" ? j`<path class=${_t[n]} d="${t} L${H},${U} L0,${U} Z"></path>` : N}
        <path class=${ht[n]} d=${t} fill="none" stroke-width="2.5" vector-effect="non-scaling-stroke"></path>
      `;
		}
		let d = t.length ? j`<path class="stroke-muted" d=${vt(l(t))} fill="none" stroke-width="1.5" stroke-dasharray="4 4" vector-effect="non-scaling-stroke"></path>` : N;
		return A`<svg
      part="chart"
      role="img"
      aria-label=${e.length ? `${this.label}: from ${e[0]} to ${e[e.length - 1]}` : this.label}
      viewBox="0 0 ${H} ${U}"
      preserveAspectRatio="none"
      class="block size-full overflow-visible"
    >
      ${d}${u}
    </svg>`;
	}
};
customElements.get("ui-sparkline") || customElements.define("ui-sparkline", yt);
// src/components/bar-chart/bar-chart.js
var bt = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
        height: 14rem;
      }
    `];
	static properties = {
		data: { type: Array },
		highlight: {
			type: Number,
			reflect: !0
		},
		label: {
			type: String,
			reflect: !0
		}
	};
	constructor() {
		super(), this.data = [], this.highlight = void 0, this.label = "Chart";
	}
	render() {
		let e = Array.isArray(this.data) ? this.data : [], t = e.map((e) => Math.max(0, Number(e.value) || 0)), n = Math.max(1, ...t), r = this.highlight ?? t.indexOf(Math.max(...t)), i = e.map((e) => `${e.label} ${e.value}`).join(", ");
		return A`
      <div class="flex h-full flex-col gap-3" role="img" aria-label="${this.label}: ${i}">
        <div part="bars" class="flex min-h-0 flex-1 items-end gap-3 border-b border-border">
          ${t.map((e, t) => A`<div
              part="bar"
              class="flex-1 rounded-t-ui transition-[height] duration-500 motion-reduce:transition-none ${t === r ? "bg-linear-to-br from-primary to-info" : "bg-primary/25"}"
              style="height: ${e / n * 100}%"
            ></div>`)}
        </div>
        <div part="labels" class="flex gap-3" aria-hidden="true">
          ${e.map((e) => A`<span class="flex-1 text-center text-sm font-medium opacity-70">${e.label}</span>`)}
        </div>
      </div>
    `;
	}
};
customElements.get("ui-bar-chart") || customElements.define("ui-bar-chart", bt);
// src/components/error-page/error-page.js
var xt = {
	default: "bg-surface text-text",
	primary: "bg-primary text-surface"
}, St = {
	default: "text-muted",
	primary: "opacity-90"
}, Ct = {
	default: "text-muted/10",
	primary: "text-black/10"
}, wt = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: flex;
      }
      ::slotted([slot='illustration']) {
        max-width: 100%;
        height: auto;
      }
    `];
	static properties = {
		heading: {
			type: String,
			reflect: !0
		},
		code: {
			type: String,
			reflect: !0
		},
		tone: {
			type: String,
			reflect: !0
		},
		_hasIllustration: { state: !0 }
	};
	constructor() {
		super(), this.heading = "", this.code = "", this.tone = "default", this._hasIllustration = !1;
	}
	render() {
		let e = xt[this.tone] ? this.tone : "default";
		return A`
      <div part="page" class="relative isolate flex flex-1 items-center justify-center overflow-hidden px-6 py-16 ${xt[e]}">
        ${this.code ? A`<div
              part="watermark"
              aria-hidden="true"
              class="pointer-events-none absolute inset-0 -z-10 flex items-center justify-center text-[clamp(8rem,30vw,30rem)] leading-none font-black tracking-tighter select-none ${Ct[e]}"
            >
              ${this.code}
            </div>` : N}
        <div class="flex max-w-xl flex-col items-center gap-4 text-center">
          <div part="illustration" class="mb-6" ?hidden=${!this._hasIllustration}>
            <slot name="illustration" @slotchange=${(e) => this._hasIllustration = e.target.assignedElements().length > 0}></slot>
          </div>
          <h1 part="heading" class="m-0 font-bold tracking-tight ${this.code ? "text-4xl" : "text-2xl"}">
            ${this.heading}${this.code ? A`<span class="sr-only"> (error ${this.code})</span>` : N}
          </h1>
          <div part="description" class="text-lg leading-relaxed ${St[e]}"><slot></slot></div>
          <div part="actions" class="mt-6 flex flex-wrap justify-center gap-3"><slot name="actions"></slot></div>
        </div>
      </div>
    `;
	}
};
customElements.get("ui-error-page") || customElements.define("ui-error-page", wt);
// node_modules/.pnpm/lit-html@3.3.3/node_modules/lit-html/directive.js
var W = {
	ATTRIBUTE: 1,
	CHILD: 2,
	PROPERTY: 3,
	BOOLEAN_ATTRIBUTE: 4,
	EVENT: 5,
	ELEMENT: 6
}, Tt = (e) => (...t) => ({
	_$litDirective$: e,
	values: t
}), Et = class {
	constructor(e) {}
	get _$AU() {
		return this._$AM._$AU;
	}
	_$AT(e, t, n) {
		this._$Ct = e, this._$AM = t, this._$Ci = n;
	}
	_$AS(e, t) {
		return this.update(e, t);
	}
	update(e, t) {
		return this.render(...t);
	}
}, { I: Dt } = De, Ot = (e) => e.strings === void 0, kt = {}, At = (e, t = kt) => e._$AH = t, G = Tt(class extends Et {
	constructor(e) {
		if (super(e), e.type !== W.PROPERTY && e.type !== W.ATTRIBUTE && e.type !== W.BOOLEAN_ATTRIBUTE) throw Error("The `live` directive is not allowed on child or event bindings");
		if (!Ot(e)) throw Error("`live` bindings can only contain a single expression");
	}
	render(e) {
		return e;
	}
	update(e, [t]) {
		if (t === M || t === N) return t;
		let n = e.element, r = e.name;
		if (e.type === W.PROPERTY) {
			if (t === n[r]) return M;
		} else if (e.type === W.BOOLEAN_ATTRIBUTE) {
			if (!!t === n.hasAttribute(r)) return M;
		} else if (e.type === W.ATTRIBUTE && n.getAttribute(r) === t + "") return M;
		return At(e), t;
	}
}), K = (e) => e ?? N, jt = "flex items-center gap-2 rounded-ui border bg-surface px-3 transition-colors motion-reduce:transition-none focus-within:outline-2 focus-within:outline-offset-1 focus-within:outline-primary", q = {
	none: "border-border",
	success: "border-success",
	error: "border-danger"
}, Mt = {
	none: "text-muted",
	success: "text-success",
	error: "text-danger"
}, Nt = "min-w-0 flex-1 appearance-none bg-transparent py-2.5 text-text outline-none placeholder:text-muted disabled:cursor-not-allowed disabled:opacity-60", Pt = {
	success: j`<circle cx="12" cy="12" r="10" class="fill-success stroke-success" /><path d="m8 12 3 3 5-6" class="stroke-white" />`,
	error: j`<circle cx="12" cy="12" r="10" /><path d="M12 8v4M12 16h.01" />`
};
function Ft({ label: e, description: t, message: n, status: r, counter: i, field: a }) {
	return A`<div class="flex flex-col gap-1.5">
    ${e || i ? A`<div class="flex items-baseline justify-between gap-4">
          <label part="label" for="control" class="text-sm font-semibold">${e}</label>${i ?? N}
        </div>` : N}
    ${t ? A`<p id="description" part="description" class="m-0 text-sm text-muted">${t}</p>` : N}
    ${a}
    ${n ? A`<p id="message" part="message" class="m-0 text-sm ${Mt[r]}" role=${r === "error" ? "alert" : N}>
          ${n}
        </p>` : N}
  </div>`;
}
var It = class extends I {
	static formAssociated = !0;
	static shadowRootOptions = {
		...I.shadowRootOptions,
		delegatesFocus: !0
	};
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
      ::slotted(svg) {
        width: 1.125rem;
        height: 1.125rem;
        flex-shrink: 0;
        opacity: 0.7;
      }
    `];
	static properties = {
		label: {
			type: String,
			reflect: !0
		},
		description: {
			type: String,
			reflect: !0
		},
		name: {
			type: String,
			reflect: !0
		},
		value: { type: String },
		type: {
			type: String,
			reflect: !0
		},
		placeholder: {
			type: String,
			reflect: !0
		},
		autocomplete: {
			type: String,
			reflect: !0
		},
		inputmode: {
			type: String,
			reflect: !0
		},
		pattern: {
			type: String,
			reflect: !0
		},
		maxlength: {
			type: Number,
			reflect: !0
		},
		counter: {
			type: Boolean,
			reflect: !0
		},
		multiline: {
			type: Boolean,
			reflect: !0
		},
		rows: {
			type: Number,
			reflect: !0
		},
		required: {
			type: Boolean,
			reflect: !0
		},
		disabled: {
			type: Boolean,
			reflect: !0
		},
		readonly: {
			type: Boolean,
			reflect: !0
		},
		status: {
			type: String,
			reflect: !0
		},
		message: {
			type: String,
			reflect: !0
		},
		revealable: {
			type: Boolean,
			reflect: !0
		},
		_revealed: { state: !0 }
	};
	#e = this.attachInternals();
	constructor() {
		super(), this.label = "", this.description = "", this.value = "", this.type = "text", this.multiline = !1, this.rows = 3, this.counter = !1, this.required = !1, this.disabled = !1, this.readonly = !1, this.status = "none", this.message = "";
	}
	get #t() {
		return this.renderRoot?.querySelector("#control") ?? null;
	}
	get form() {
		return this.#e.form;
	}
	get validity() {
		return this.#e.validity;
	}
	checkValidity() {
		return this.#e.checkValidity();
	}
	reportValidity() {
		return this.#e.reportValidity();
	}
	formResetCallback() {
		this.value = this.getAttribute("value") ?? "";
	}
	formDisabledCallback(e) {
		this.disabled = e;
	}
	updated() {
		this.#e.setFormValue(this.value ?? "");
		let e = this.#t;
		e && this.#e.setValidity(e.validity, e.validationMessage, e);
	}
	#n = (e) => {
		this.value = e.target.value;
	};
	#r = (e) => {
		e.stopPropagation(), this.dispatchEvent(new Event("change", {
			bubbles: !0,
			composed: !0
		}));
	};
	render() {
		let e = q[this.status] ? this.status : "none", t = [this.description && "description", this.message && "message"].filter(Boolean).join(" ") || void 0, n = { class: `${Nt} ${this.multiline ? "resize-y" : ""}` }, r = this.multiline ? A`<textarea
          id="control"
          part="control"
          class=${n.class}
          name=${K(this.name)}
          rows=${this.rows}
          placeholder=${K(this.placeholder)}
          maxlength=${K(this.maxlength)}
          ?required=${this.required}
          ?disabled=${this.disabled}
          ?readonly=${this.readonly}
          aria-invalid=${e === "error" ? "true" : N}
          aria-describedby=${K(t)}
          .value=${G(this.value ?? "")}
          @input=${this.#n}
          @change=${this.#r}
        ></textarea>` : A`<input
          id="control"
          part="control"
          class=${n.class}
          type=${this.revealable && this._revealed ? "text" : this.type}
          name=${K(this.name)}
          placeholder=${K(this.placeholder)}
          autocomplete=${K(this.autocomplete)}
          inputmode=${K(this.inputmode)}
          pattern=${K(this.pattern)}
          maxlength=${K(this.maxlength)}
          ?required=${this.required}
          ?disabled=${this.disabled}
          ?readonly=${this.readonly}
          aria-invalid=${e === "error" ? "true" : N}
          aria-describedby=${K(t)}
          .value=${G(this.value ?? "")}
          @input=${this.#n}
          @change=${this.#r}
        />`, i = Pt[e], a = A`<div part="field" class="${jt} ${q[e]} ${this.multiline ? "items-start" : ""}">
      <slot name="prefix"></slot>
      ${r}
      <slot name="suffix"></slot>
      ${this.revealable && !this.multiline ? A`<button
            type="button"
            part="reveal"
            class="-mr-1 inline-flex cursor-pointer rounded-sm p-1 text-muted hover:text-text focus-visible:outline-2 focus-visible:outline-primary disabled:cursor-not-allowed"
            aria-label="Show password"
            aria-pressed=${String(!!this._revealed)}
            ?disabled=${this.disabled}
            @click=${() => this._revealed = !this._revealed}
          >
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"></path>
              <circle cx="12" cy="12" r="3"></circle>
              ${this._revealed ? A`<path d="m3 3 18 18"></path>` : N}
            </svg>
          </button>` : N}
      ${i ? A`<svg
            class="size-5 shrink-0 ${Mt[e]}"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
          >
            ${i}
          </svg>` : N}
    </div>`, o = this.counter && this.maxlength ? A`<span part="counter" class="text-sm tabular-nums opacity-70" aria-hidden="true"
            >${(this.value ?? "").length} / ${this.maxlength}</span
          >` : N, s = this.querySelector(":scope > [slot=\"label-end\"]") === null ? o : A`${o}<slot name="label-end" class="text-sm"></slot>`;
		return Ft({
			label: this.label,
			description: this.description,
			message: this.message,
			status: e,
			counter: s,
			field: a
		});
	}
};
customElements.get("ui-input") || customElements.define("ui-input", It);
// src/components/select/select.js
var Lt = class extends I {
	static formAssociated = !0;
	static shadowRootOptions = {
		...I.shadowRootOptions,
		delegatesFocus: !0
	};
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
    `];
	static properties = {
		label: {
			type: String,
			reflect: !0
		},
		description: {
			type: String,
			reflect: !0
		},
		name: {
			type: String,
			reflect: !0
		},
		value: { type: String },
		required: {
			type: Boolean,
			reflect: !0
		},
		disabled: {
			type: Boolean,
			reflect: !0
		},
		status: {
			type: String,
			reflect: !0
		},
		message: {
			type: String,
			reflect: !0
		},
		_options: { state: !0 }
	};
	#e = this.attachInternals();
	#t = new MutationObserver(() => this.#n());
	constructor() {
		super(), this.label = "", this.description = "", this.value = void 0, this.required = !1, this.disabled = !1, this.status = "none", this.message = "", this._options = [];
	}
	connectedCallback() {
		super.connectedCallback(), this.#n(), this.#t.observe(this, {
			childList: !0,
			subtree: !0,
			characterData: !0,
			attributeFilter: [
				"selected",
				"disabled",
				"value",
				"label"
			]
		});
	}
	disconnectedCallback() {
		super.disconnectedCallback(), this.#t.disconnect();
	}
	#n() {
		this._options = [...this.querySelectorAll("option")].map((e) => ({
			value: e.value,
			label: e.textContent ?? "",
			disabled: e.disabled,
			selected: e.hasAttribute("selected")
		})), this.value === void 0 && (this.value = (this._options.find((e) => e.selected) ?? this._options[0])?.value);
	}
	formResetCallback() {
		this.value = (this._options.find((e) => e.selected) ?? this._options[0])?.value;
	}
	formDisabledCallback(e) {
		this.disabled = e;
	}
	updated() {
		this.#e.setFormValue(this.value ?? "");
		let e = this.renderRoot.querySelector("select");
		e && (e.value = this.value ?? "", this.#e.setValidity(e.validity, e.validationMessage, e));
	}
	#r = (e) => {
		e.stopPropagation(), this.value = e.target.value, this.dispatchEvent(new Event("change", {
			bubbles: !0,
			composed: !0
		}));
	};
	render() {
		let e = q[this.status] ? this.status : "none", t = [this.description && "description", this.message && "message"].filter(Boolean).join(" ") || void 0, n = A`<div part="field" class="${jt} ${q[e]} relative">
      <select
        id="control"
        part="control"
        class="${Nt} cursor-pointer pr-8"
        name=${K(this.name)}
        ?required=${this.required}
        ?disabled=${this.disabled}
        aria-invalid=${e === "error" ? "true" : N}
        aria-describedby=${K(t)}
        @change=${this.#r}
      >
        ${this._options.map((e) => A`<option value=${e.value} ?disabled=${e.disabled} ?selected=${e.value === this.value}>${e.label}</option>`)}
      </select>
      <svg
        class="pointer-events-none absolute right-3 size-4 opacity-70"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="2"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
      >
        <path d="m6 9 6 6 6-6"></path>
      </svg>
      <div hidden><slot></slot></div>
    </div>`;
		return Ft({
			label: this.label,
			description: this.description,
			message: this.message,
			status: e,
			field: n
		});
	}
};
customElements.get("ui-select") || customElements.define("ui-select", Lt);
// src/components/switch/switch.js
var Rt = {
	start: "flex items-center gap-3",
	end: "flex flex-row-reverse items-center justify-between gap-6"
}, zt = class extends I {
	static formAssociated = !0;
	static shadowRootOptions = {
		...I.shadowRootOptions,
		delegatesFocus: !0
	};
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
    `];
	static properties = {
		checked: {
			type: Boolean,
			reflect: !0
		},
		label: {
			type: String,
			reflect: !0
		},
		description: {
			type: String,
			reflect: !0
		},
		name: {
			type: String,
			reflect: !0
		},
		value: {
			type: String,
			reflect: !0
		},
		disabled: {
			type: Boolean,
			reflect: !0
		},
		position: {
			type: String,
			reflect: !0
		}
	};
	#e = this.attachInternals();
	#t = void 0;
	constructor() {
		super(), this.checked = !1, this.label = "", this.description = "", this.value = "on", this.disabled = !1, this.position = "start";
	}
	connectedCallback() {
		super.connectedCallback(), this.#t ??= this.hasAttribute("checked");
	}
	formResetCallback() {
		this.checked = this.#t ?? !1;
	}
	formDisabledCallback(e) {
		this.disabled = e;
	}
	updated() {
		this.#e.setFormValue(this.checked ? this.value : null);
	}
	#n = (e) => {
		e.stopPropagation(), this.checked = e.target.checked, this.dispatchEvent(new Event("change", {
			bubbles: !0,
			composed: !0
		}));
	};
	render() {
		return A`
      <label class="${Rt[this.position] ?? Rt.start} ${this.disabled ? "cursor-not-allowed opacity-60" : "cursor-pointer"}">
        <span class="relative inline-flex h-6 w-11 shrink-0">
          <input
            type="checkbox"
            role="switch"
            class="peer absolute inset-0 z-10 m-0 cursor-[inherit] opacity-0"
            name=${K(this.name)}
            .checked=${G(this.checked)}
            ?disabled=${this.disabled}
            aria-describedby=${this.description ? "description" : N}
            @change=${this.#n}
          />
          <span
            part="track"
            class="absolute inset-0 rounded-full bg-muted/30 transition-colors motion-reduce:transition-none peer-checked:bg-primary peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary"
          ></span>
          <span
            part="thumb"
            class="absolute top-0.5 left-0.5 size-5 rounded-full bg-white shadow-sm transition-transform motion-reduce:transition-none peer-checked:translate-x-5"
          ></span>
        </span>
        <span class="flex flex-col">
          <span part="label" class="font-medium">${this.label}</span>
          ${this.description ? A`<span id="description" part="description" class="text-sm text-muted">${this.description}</span>` : N}
        </span>
      </label>
    `;
	}
};
customElements.get("ui-switch") || customElements.define("ui-switch", zt);
// src/components/avatar/avatar.js
var Bt = {
	sm: "size-8 text-xs",
	md: "size-10 text-sm",
	lg: "size-16 text-xl",
	xl: "size-24 text-3xl"
}, Vt = {
	sm: "ring-2 ring-surface",
	md: "ring-2 ring-surface",
	lg: "ring-4 ring-surface",
	xl: "ring-4 ring-surface"
}, Ht = {
	sm: "size-2.5",
	md: "size-3",
	lg: "size-4",
	xl: "size-5"
}, Ut = {
	online: "bg-success",
	busy: "bg-danger",
	away: "bg-warning",
	offline: "bg-muted"
}, Wt = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: inline-block;
        vertical-align: middle;
      }
    `];
	static properties = {
		src: {
			type: String,
			reflect: !0
		},
		name: {
			type: String,
			reflect: !0
		},
		size: {
			type: String,
			reflect: !0
		},
		status: {
			type: String,
			reflect: !0
		},
		ring: {
			type: Boolean,
			reflect: !0
		},
		_broken: { state: !0 }
	};
	constructor() {
		super(), this.name = "", this.size = "md", this.ring = !1, this._broken = !1;
	}
	willUpdate(e) {
		e.has("src") && (this._broken = !1);
	}
	get initials() {
		let e = (this.name ?? "").trim().split(/\s+/).filter(Boolean);
		return ((e[0]?.[0] ?? "") + (e.length > 1 ? e[e.length - 1][0] : "")).toUpperCase();
	}
	render() {
		let e = Bt[this.size] ? this.size : "md", t = this.src && !this._broken;
		return A`
      <span class="relative inline-flex">
        <span
          part="avatar"
          role="img"
          aria-label=${this.name || "Avatar"}
          class="inline-flex items-center justify-center overflow-hidden rounded-full bg-primary/15 font-semibold text-primary ${Bt[e]} ${this.ring ? Vt[e] : ""}"
        >
          ${t ? A`<img class="size-full object-cover" src=${this.src} alt="" @error=${() => this._broken = !0} />` : A`<span aria-hidden="true">${this.initials}</span>`}
        </span>
        ${Ut[this.status] ? A`<span
              part="status"
              class="absolute right-0 bottom-0 rounded-full ring-2 ring-surface ${Ht[e]} ${Ut[this.status]}"
            ></span>` : N}
      </span>
    `;
	}
};
customElements.get("ui-avatar") || customElements.define("ui-avatar", Wt);
// src/components/tabs/tabs.js
var Gt = 0, Kt = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
    `];
	static properties = { selected: {
		type: Number,
		reflect: !0
	} };
	constructor() {
		super(), this.selected = 0;
	}
	get tabs() {
		return [...this.children].filter((e) => e.localName === "ui-tab");
	}
	get panels() {
		return [...this.children].filter((e) => e.localName === "ui-tab-panel");
	}
	#e = () => {
		let { tabs: e, panels: t } = this;
		e.forEach((e, n) => {
			e.id ||= `ui-tab-${++Gt}`;
			let r = t[n];
			r && (r.id ||= `ui-tab-panel-${++Gt}`, e.setAttribute("aria-controls", r.id), r.setAttribute("aria-labelledby", e.id), r.hidden = n !== this.selected), e.toggleAttribute("selected", n === this.selected), e.setAttribute("aria-selected", String(n === this.selected)), e.tabIndex = n === this.selected ? 0 : -1;
		});
	};
	updated() {
		this.#e();
	}
	#t(e, t) {
		let n = this.tabs;
		if (!n.length) return;
		let r = (e + n.length) % n.length;
		t && n[r].focus(), r !== this.selected && (this.selected = r, this.dispatchEvent(new CustomEvent("change", {
			detail: { selected: r },
			bubbles: !0,
			composed: !0
		})));
	}
	#n = (e) => {
		let t = this.tabs.findIndex((t) => e.composedPath().includes(t));
		t >= 0 && this.#t(t, !1);
	};
	#r = (e) => {
		let t = {
			ArrowRight: this.selected + 1,
			ArrowLeft: this.selected - 1,
			Home: 0,
			End: this.tabs.length - 1
		};
		e.key in t && (e.preventDefault(), this.#t(t[e.key], !0));
	};
	render() {
		return A`
      <div
        part="tablist"
        role="tablist"
        class="grid auto-cols-fr grid-flow-col gap-1 rounded-ui bg-muted/10 p-1"
        @click=${this.#n}
        @keydown=${this.#r}
      >
        <slot name="tab" @slotchange=${this.#e}></slot>
      </div>
      <div class="pt-6"><slot @slotchange=${this.#e}></slot></div>
    `;
	}
}, qt = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
        outline: none;
      }
      :host(:focus-visible) [part='tab'] {
        outline: 2px solid var(--color-primary);
        outline-offset: 2px;
      }
      ::slotted(svg) {
        width: 1.125rem;
        height: 1.125rem;
      }
    `];
	static properties = { selected: {
		type: Boolean,
		reflect: !0
	} };
	connectedCallback() {
		super.connectedCallback(), this.slot = "tab", this.setAttribute("role", "tab");
	}
	render() {
		return A`<div
      part="tab"
      class="flex cursor-pointer items-center justify-center gap-2 rounded-ui border px-4 py-2 font-medium transition-colors select-none motion-reduce:transition-none ${this.selected ? "border-border bg-surface text-text shadow-sm" : "border-transparent text-muted hover:text-text"}"
    >
      <slot></slot>
    </div>`;
	}
}, Jt = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
    `];
	connectedCallback() {
		super.connectedCallback(), this.setAttribute("role", "tabpanel");
	}
	render() {
		return A`<slot></slot>`;
	}
};
customElements.get("ui-tabs") || customElements.define("ui-tabs", Kt), customElements.get("ui-tab") || customElements.define("ui-tab", qt), customElements.get("ui-tab-panel") || customElements.define("ui-tab-panel", Jt);
// src/components/nav/nav.js
var Yt = 0, Xt = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
    `];
	static properties = { label: {
		type: String,
		reflect: !0
	} };
	#e = `ui-nav-group-${++Yt}`;
	render() {
		return A`<div role="group" aria-labelledby=${K(this.label ? this.#e : void 0)} class="flex flex-col gap-1">
      ${this.label ? A`<div id=${this.#e} part="label" class="px-3 pb-1 text-xs font-semibold tracking-wider text-muted uppercase">
            ${this.label}
          </div>` : N}
      <slot></slot>
    </div>`;
	}
}, Zt = {
	default: {
		base: "rounded-ui px-3 py-2",
		active: "border-primary/30 bg-primary/10 font-semibold text-primary",
		idle: "border-transparent bg-transparent text-text hover:bg-muted/10"
	},
	notch: {
		base: "rounded-l-[1.25rem] px-4 py-3",
		active: "border-transparent bg-surface font-semibold text-primary",
		idle: "border-transparent bg-transparent text-text hover:text-primary"
	}
}, Qt = class extends I {
	static shadowRootOptions = {
		...I.shadowRootOptions,
		delegatesFocus: !0
	};
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
      ::slotted(svg) {
        width: 1.25rem;
        height: 1.25rem;
        flex-shrink: 0;
      }
      /* Notch: concave corners above and below the current item, in the surface colour. */
      :host([variant='notch'][active]) [part='link'] {
        --r: 1.25rem;
        position: relative;
      }
      :host([variant='notch'][active]) [part='link']::before,
      :host([variant='notch'][active]) [part='link']::after {
        content: '';
        position: absolute;
        right: 0;
        width: var(--r);
        height: var(--r);
        pointer-events: none;
      }
      :host([variant='notch'][active]) [part='link']::before {
        bottom: 100%;
        background: radial-gradient(circle at 0 0, transparent var(--r), var(--color-surface) calc(var(--r) + 0.5px));
      }
      :host([variant='notch'][active]) [part='link']::after {
        top: 100%;
        background: radial-gradient(circle at 0 100%, transparent var(--r), var(--color-surface) calc(var(--r) + 0.5px));
      }
    `];
	static properties = {
		href: {
			type: String,
			reflect: !0
		},
		variant: {
			type: String,
			reflect: !0
		},
		active: {
			type: Boolean,
			reflect: !0
		},
		boxed: {
			type: Boolean,
			reflect: !0
		},
		expanded: {
			type: Boolean,
			reflect: !0
		},
		_hasChildren: { state: !0 }
	};
	#e = `ui-nav-item-${++Yt}`;
	constructor() {
		super(), this.active = !1, this.boxed = !1, this.expanded = !1, this._hasChildren = !1;
	}
	#t = (e) => {
		this._hasChildren = e.target.assignedElements().length > 0;
	};
	#n() {
		this.expanded = !this.expanded, this.dispatchEvent(new CustomEvent("toggle", {
			detail: { expanded: this.expanded },
			bubbles: !0,
			composed: !0
		}));
	}
	render() {
		let e = Zt[this.variant] ?? Zt.default, t = `flex w-full cursor-pointer items-center gap-3 border text-left no-underline transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary ${e.base} ${this.active ? e.active : e.idle}`, n = this.boxed ? A`<span part="icon" class="flex size-8 shrink-0 items-center justify-center rounded-ui bg-primary/15 text-primary"><slot name="icon"></slot></span>` : A`<slot name="icon"></slot>`, r = this._hasChildren, i = A`${n}<span class="min-w-0 flex-1 truncate"><slot></slot></span>${r ? A`<svg
            class="size-4 shrink-0 text-muted transition-transform motion-reduce:transition-none ${this.expanded ? "rotate-90" : ""}"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            aria-hidden="true"
          >
            <path d="m9 18 6-6-6-6"></path>
          </svg>` : N}`;
		return A`${r || !this.href ? A`<button
            part="link"
            type="button"
            class=${t}
            aria-expanded=${r ? String(this.expanded) : N}
            aria-controls=${r ? this.#e : N}
            aria-current=${this.active && !r ? "page" : N}
            @click=${r ? this.#n : N}
          >
            ${i}
          </button>` : A`<a part="link" href=${this.href} aria-current=${this.active ? "page" : N} class=${t}>${i}</a>`}
      <div
        id=${this.#e}
        part="children"
        class="ml-6 mt-1 flex-col gap-1 border-l border-border pl-3 ${r && this.expanded ? "flex" : "hidden"}"
        role="group"
      >
        <slot name="children" @slotchange=${this.#t}></slot>
      </div>`;
	}
};
customElements.get("ui-nav-group") || customElements.define("ui-nav-group", Xt), customElements.get("ui-nav-item") || customElements.define("ui-nav-item", Qt);
// src/components/breadcrumbs/breadcrumbs.js
var $t = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
    `];
	static properties = { label: {
		type: String,
		reflect: !0
	} };
	constructor() {
		super(), this.label = "Breadcrumb";
	}
	render() {
		return A`<nav aria-label=${this.label}>
      <div part="list" role="list" class="flex flex-wrap items-center gap-2"><slot></slot></div>
    </nav>`;
	}
}, en = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
      }
      :host(:first-of-type) [part='separator'] {
        display: none;
      }
    `];
	static properties = { href: {
		type: String,
		reflect: !0
	} };
	connectedCallback() {
		super.connectedCallback(), this.setAttribute("role", "listitem");
	}
	render() {
		return A`
      <span part="separator" class="text-muted/60" aria-hidden="true">/</span>
      ${this.href ? A`<a
            part="link"
            href=${this.href}
            class="text-muted no-underline hover:text-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
            ><slot></slot
          ></a>` : A`<span part="link" aria-current="page" class="font-medium text-text"><slot></slot></span>`}
    `;
	}
};
customElements.get("ui-breadcrumbs") || customElements.define("ui-breadcrumbs", $t), customElements.get("ui-breadcrumb-item") || customElements.define("ui-breadcrumb-item", en);
// src/components/list-item/list-item.js
var tn = {
	...et,
	none: "border-transparent"
}, nn = {
	action: "gap-4 py-4",
	detail: "gap-4 py-3.5"
}, rn = {
	action: "font-semibold",
	detail: "text-muted"
}, an = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
      :host(:not(:first-child)) [part='row'] {
        border-top: 1px solid var(--color-border);
      }
      ::slotted([slot='end']) {
        flex-shrink: 0;
      }
    `];
	static properties = {
		description: {
			type: String,
			reflect: !0
		},
		variant: {
			type: String,
			reflect: !0
		},
		iconTone: {
			type: String,
			reflect: !0,
			attribute: "icon-tone"
		},
		_hasIcon: { state: !0 }
	};
	constructor() {
		super(), this.description = "", this.variant = "action", this.iconTone = "primary", this._hasIcon = !1;
	}
	render() {
		let e = nn[this.variant] ? this.variant : "action";
		return A`<div part="row" class="flex items-center ${nn[e]}">
      <span
        part="icon"
        class="inline-flex shrink-0 items-center justify-center rounded-ui border ${this.iconTone === "none" ? "" : "size-12"} ${tn[this.iconTone] ?? tn.primary}"
        ?hidden=${!this._hasIcon}
      >
        <slot name="icon" @slotchange=${(e) => this._hasIcon = e.target.assignedElements().length > 0}></slot>
      </span>
      <div class="flex min-w-0 flex-1 flex-col gap-0.5">
        <span part="title" class=${rn[e]}><slot></slot></span>
        ${this.description ? A`<span part="description" class="text-muted">${this.description}</span>` : N}
      </div>
      <slot name="end"></slot>
    </div>`;
	}
};
customElements.get("ui-list-item") || customElements.define("ui-list-item", an);
// src/components/calendar/calendar.js
var J = 864e5, on = 3.5, sn = `${Pe} rounded-ui ${L.secondary} ${R.sm}`, cn = {
	day: "Day",
	week: "Week",
	month: "Month"
}, Y = (e) => {
	let [t, n = ""] = String(e).split("T"), [r, i, a] = t.split("-").map(Number), [o = 0, s = 0] = n.split(":").map(Number);
	return {
		day: Date.UTC(r, i - 1, a),
		hour: o,
		minute: s,
		hasTime: !!n
	};
}, ln = (e) => new Date(e).toISOString().slice(0, 10), un = (e, t) => `${e % 12 || 12}${t ? `:${String(t).padStart(2, "0")}` : ""}${e < 12 ? "a" : "p"}`;
function dn(e, t, n = 7) {
	let r = t + (n - 1) * J, i = [], a = [];
	for (let o of e) {
		if (o.endDay < t || o.startDay > r) continue;
		let e = Math.max(0, Math.round((o.startDay - t) / J)), s = Math.min(n - 1, Math.round((o.endDay - t) / J)), c = i.findIndex((t) => t < e);
		c === -1 && (c = i.length), i[c] = s, a.push({
			event: o,
			from: e,
			to: s,
			lane: c
		});
	}
	return {
		placed: a,
		laneCount: i.length
	};
}
function fn(e) {
	let t = [], n = [], r = -1, i = [], a = () => {
		for (let e of n) e.cols = i.length;
		n = [], i = [];
	};
	for (let o of e) {
		o.from >= r && a();
		let e = i.findIndex((e) => e <= o.from);
		e === -1 && (e = i.length), i[e] = o.to, r = Math.max(r, o.to);
		let s = {
			...o,
			col: e,
			cols: 1
		};
		n.push(s), t.push(s);
	}
	return a(), t;
}
var pn = (e) => {
	let t = e.color ?? "var(--color-primary)";
	return e.variant === "solid" ? `background: ${t}; color: var(--color-surface)` : `border-left: 2px solid ${t}; background: color-mix(in srgb, ${t} 15%, var(--color-surface))`;
}, mn = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
    `];
	static properties = {
		view: {
			type: String,
			reflect: !0
		},
		views: { type: Array },
		month: {
			type: String,
			reflect: !0
		},
		date: {
			type: String,
			reflect: !0
		},
		events: { type: Array },
		weekStart: {
			type: Number,
			reflect: !0,
			attribute: "week-start"
		},
		maxEvents: {
			type: Number,
			reflect: !0,
			attribute: "max-events"
		},
		dayStart: {
			type: Number,
			reflect: !0,
			attribute: "day-start"
		},
		dayEnd: {
			type: Number,
			reflect: !0,
			attribute: "day-end"
		},
		today: {
			type: String,
			reflect: !0
		},
		locale: {
			type: String,
			reflect: !0
		}
	};
	#e = 0;
	constructor() {
		super(), this.view = "month", this.views = [], this.month = void 0, this.date = void 0, this.events = [], this.weekStart = 0, this.maxEvents = 0, this.dayStart = 8, this.dayEnd = 18, this.today = void 0, this.locale = void 0;
	}
	connectedCallback() {
		super.connectedCallback(), this.#e = window.setInterval(() => this.view !== "month" && this.requestUpdate(), 6e4);
	}
	disconnectedCallback() {
		super.disconnectedCallback(), clearInterval(this.#e);
	}
	get #t() {
		if (this.today) return this.today.slice(0, 10);
		let e = /* @__PURE__ */ new Date();
		return `${e.getFullYear()}-${String(e.getMonth() + 1).padStart(2, "0")}-${String(e.getDate()).padStart(2, "0")}`;
	}
	get #n() {
		if (this.today?.includes("T")) {
			let { hour: e, minute: t } = Y(this.today);
			return e * 60 + t;
		}
		let e = /* @__PURE__ */ new Date();
		return e.getHours() * 60 + e.getMinutes();
	}
	get #r() {
		return /^\d{4}-\d{2}$/.test(this.month ?? "") ? this.month : this.#t.slice(0, 7);
	}
	get #i() {
		return /^\d{4}-\d{2}-\d{2}$/.test(this.date ?? "") ? this.date : this.#t;
	}
	#a(e) {
		if (this.view === "month") {
			let [t, n] = this.#r.split("-").map(Number);
			this.#s(ln(Date.UTC(t, n - 1 + e, 1)).slice(0, 7));
		} else this.#c(ln(Y(this.#i).day + e * (this.view === "week" ? 7 : 1) * J));
	}
	#o() {
		this.view === "month" ? this.#s(this.#t.slice(0, 7)) : this.#c(this.#t);
	}
	#s(e) {
		e !== this.#r && (this.month = e, this.#u("month-change", { month: e }));
	}
	#c(e) {
		e !== this.#i && (this.date = e, this.#u("date-change", { date: e }));
	}
	#l(e) {
		e !== this.view && (e === "month" ? this.month = this.#i.slice(0, 7) : this.view === "month" && !this.#i.startsWith(this.#r) && (this.date = `${this.#r}-01`), this.view = e, this.#u("view-change", { view: e }));
	}
	#u(e, t) {
		this.dispatchEvent(new CustomEvent(e, {
			detail: t,
			bubbles: !0,
			composed: !0
		}));
	}
	get #d() {
		return this.locale || document.documentElement.lang || void 0;
	}
	get #f() {
		return (Array.isArray(this.events) ? this.events : []).map((e) => {
			let t = Y(e.start), n = e.end ? Y(e.end) : t, r = !e.allDay && t.hasTime;
			return {
				source: e,
				startDay: t.day,
				endDay: Math.max(t.day, n.day),
				timed: r,
				from: t.hour * 60 + t.minute,
				to: e.end && n.hasTime ? n.day > t.day ? 1440 : n.hour * 60 + n.minute : t.hour * 60 + t.minute + 60,
				time: r ? un(t.hour, t.minute) : ""
			};
		}).filter((e) => Number.isFinite(e.startDay)).sort((e, t) => e.startDay - t.startDay || t.endDay - t.startDay - (e.endDay - e.startDay) || e.from - t.from);
	}
	render() {
		let e = this.#d, t, n;
		if (this.view === "month") {
			let [r, i] = this.#r.split("-").map(Number);
			t = new Intl.DateTimeFormat(e, {
				month: "long",
				year: "numeric",
				timeZone: "UTC"
			}).format(Date.UTC(r, i - 1, 1)), n = this.#p(r, i);
		} else {
			let r = Y(this.#i).day, i = this.view === "week" ? 7 : 1, a = this.view === "week" ? r - (new Date(r).getUTCDay() - this.weekStart % 7 + 7) % 7 * J : r, o = new Intl.DateTimeFormat(e, {
				month: "short",
				day: "numeric",
				year: "numeric",
				timeZone: "UTC"
			});
			t = i === 1 ? new Intl.DateTimeFormat(e, {
				dateStyle: "full",
				timeZone: "UTC"
			}).format(a) : o.formatRange(a, a + 6 * J), n = this.#m(a, i);
		}
		let r = this.view === "month" ? "month" : this.view, i = Array.isArray(this.views) ? this.views.filter((e) => e in cn) : [];
		return A`
      <div part="header" class="mb-4 flex flex-wrap items-center gap-3">
        <h2 part="title" class="m-0 mr-auto text-lg font-semibold" aria-live="polite">${t}</h2>
        <div class="flex items-center gap-2">
          <button type="button" class=${sn} @click=${this.#o}>Today</button>
          <button type="button" class=${sn} aria-label="Previous ${r}" @click=${() => this.#a(-1)}>${hn("m15 18-6-6 6-6")}</button>
          <button type="button" class=${sn} aria-label="Next ${r}" @click=${() => this.#a(1)}>${hn("m9 18 6-6-6-6")}</button>
        </div>
        ${i.length > 1 ? A`<div class="flex rounded-ui bg-muted/10 p-1" role="group" aria-label="View">
              ${i.map((e) => A`<button
                    type="button"
                    class="cursor-pointer rounded-ui px-3 py-1 text-sm font-medium transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-primary ${e === this.view ? "bg-surface text-text shadow-sm" : "text-muted hover:text-text"}"
                    aria-pressed=${String(e === this.view)}
                    @click=${() => this.#l(e)}
                  >
                    ${cn[e]}
                  </button>`)}
            </div>` : N}
        <slot name="actions"></slot>
      </div>
      ${n}
    `;
	}
	#p(e, t) {
		let n = this.#d, r = Date.UTC(e, t - 1, 1), i = r - (new Date(r).getUTCDay() - this.weekStart % 7 + 7) % 7 * J, a = Y(this.#t).day, o = new Intl.DateTimeFormat(n, {
			weekday: "short",
			timeZone: "UTC"
		}), s = new Intl.DateTimeFormat(n, {
			dateStyle: "full",
			timeZone: "UTC"
		}), c = this.#f, l = this.maxEvents > 0 ? this.maxEvents : 1e400, u = Array.from({ length: 6 }, (e, t) => i + t * 7 * J);
		return A`<div part="grid" class="overflow-hidden rounded-ui border border-border">
      <div class="grid grid-cols-7 border-b border-border" aria-hidden="true">
        ${Array.from({ length: 7 }, (e, t) => A`<div class="border-border py-2 text-center text-xs font-semibold tracking-wide text-muted uppercase ${t ? "border-l" : ""}">
              ${o.format(i + t * J)}
            </div>`)}
      </div>
      ${u.map((e, n) => {
			let { placed: r, laneCount: i } = dn(c, e), o = r.filter((e) => e.lane < l), u = Array.from({ length: 7 }, (e, t) => r.filter((e) => e.lane >= l && e.from <= t && e.to >= t).length), d = Math.min(i, l) + +!!u.some(Boolean);
			return A`<div class="grid min-h-28 grid-cols-7 ${n ? "border-t border-border" : ""}" style="grid-template-rows: auto repeat(${d}, auto) 1fr">
          ${Array.from({ length: 7 }, (n, r) => {
				let i = e + r * J, o = new Date(i).getUTCMonth() === t - 1, c = i === a;
				return A`<div class="border-border ${r ? "border-l" : ""} ${o ? "" : "bg-muted/5"}" style="grid-column: ${r + 1}; grid-row: 1 / -1"></div>
              <button
                type="button"
                class="m-1 flex size-7 cursor-pointer items-center justify-center justify-self-start rounded-full text-sm tabular-nums focus-visible:outline-2 focus-visible:outline-primary ${c ? "bg-primary font-bold text-surface" : o ? "text-text hover:bg-muted/10" : "text-muted/60 hover:bg-muted/10"}"
                style="grid-column: ${r + 1}; grid-row: 1"
                aria-label=${s.format(i)}
                aria-current=${c ? "date" : N}
                @click=${() => this.#u("date-click", { date: ln(i) })}
              >
                ${new Date(i).getUTCDate()}
              </button>
              ${u[r] ? A`<button
                    type="button"
                    class="mx-1 mb-1 cursor-pointer rounded-sm px-1.5 text-left text-xs font-medium text-muted hover:text-text focus-visible:outline-2 focus-visible:outline-primary"
                    style="grid-column: ${r + 1}; grid-row: ${d + 1}"
                    aria-label="${u[r]} more on ${s.format(i)}"
                    @click=${() => this.#u("date-click", { date: ln(i) })}
                  >
                    +${u[r]} more
                  </button>` : N}`;
			})}
          ${o.map(({ event: e, from: t, to: n, lane: r }) => A`<button
              type="button"
              part="event"
              class="mx-1 mb-1 cursor-pointer truncate rounded-sm px-1.5 py-0.5 text-left text-xs font-medium text-text focus-visible:outline-2 focus-visible:outline-primary"
              style="grid-column: ${t + 1} / ${n + 2}; grid-row: ${r + 2}; ${pn(e.source)}"
              title=${e.source.title}
              @click=${() => this.#u("event-click", { event: e.source })}
            >
              ${e.time ? A`<strong>${e.time}</strong> ` : N}${e.source.title}
            </button>`)}
        </div>`;
		})}
    </div>`;
	}
	#m(e, t) {
		let n = this.#d, r = Y(this.#t).day, i = Math.max(0, Math.min(23, this.dayStart)) * 60, a = Math.max(i + 60, Math.min(24, this.dayEnd) * 60), o = a - i, s = o / 60, c = new Intl.DateTimeFormat(n, {
			weekday: "short",
			timeZone: "UTC"
		}), l = new Intl.DateTimeFormat(n, {
			dateStyle: "full",
			timeZone: "UTC"
		}), u = new Intl.DateTimeFormat(n, {
			hour: "numeric",
			timeZone: "UTC"
		}), d = new Intl.DateTimeFormat(n, {
			hour: "numeric",
			minute: "2-digit",
			timeZone: "UTC"
		}), f = (e) => d.format(Date.UTC(1970, 0, 1, 0, e)), p = this.#f, m = dn(p.filter((e) => !e.timed), e, t), h = `grid-template-columns: 5rem repeat(${t}, minmax(0, 1fr))`, g = this.#n, _ = Math.round((r - e) / J), v = _ >= 0 && _ < t && g >= i && g <= a, y = (e) => (Math.min(Math.max(e, i), a) - i) / o * 100;
		return A`<div part="grid" class="overflow-hidden rounded-ui border border-border">
      <div class="grid border-b border-border" style=${h}>
        <div></div>
        ${Array.from({ length: t }, (t, n) => {
			let i = e + n * J, a = i === r;
			return A`<button
            type="button"
            class="flex cursor-pointer flex-col items-center gap-1 border-l border-border py-2 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary"
            aria-label=${l.format(i)}
            aria-current=${a ? "date" : N}
            @click=${() => this.#u("date-click", { date: ln(i) })}
          >
            <span class="text-xs font-semibold tracking-wide uppercase ${a ? "text-primary" : "text-muted"}">${c.format(i)}</span>
            <span class="flex size-9 items-center justify-center rounded-full text-xl font-semibold tabular-nums ${a ? "bg-primary text-surface" : ""}">
              ${new Date(i).getUTCDate()}
            </span>
          </button>`;
		})}
      </div>
      ${m.placed.length ? A`<div class="grid border-b border-border py-1" style="${h}; grid-template-rows: repeat(${m.laneCount}, auto)">
            <div class="self-center px-2 text-right text-xs text-muted" style="grid-row: 1 / -1">All day</div>
            ${m.placed.map(({ event: e, from: t, to: n, lane: r }) => A`<button
                type="button"
                part="event"
                class="mx-1 mb-0.5 cursor-pointer truncate rounded-sm px-1.5 py-0.5 text-left text-xs font-medium text-text focus-visible:outline-2 focus-visible:outline-primary"
                style="grid-column: ${t + 2} / ${n + 3}; grid-row: ${r + 1}; ${pn(e.source)}"
                @click=${() => this.#u("event-click", { event: e.source })}
              >
                ${e.source.title}
              </button>`)}
          </div>` : N}
      <div class="relative grid" style="${h}; height: ${s * on}rem">
        <div class="relative" aria-hidden="true">
          ${Array.from({ length: s + 1 }, (e, t) => A`<span class="absolute right-2 -translate-y-1/2 text-xs whitespace-nowrap text-muted ${t === 0 ? "translate-y-0" : t === s ? "-translate-y-full" : ""}" style="top: ${t / s * 100}%"
                >${u.format(Date.UTC(1970, 0, 1, i / 60 + t))}</span
              >`)}
        </div>
        ${Array.from({ length: t }, (t, n) => {
			let o = e + n * J, s = fn(p.filter((e) => e.timed && e.startDay === o && e.to > i && e.from < a));
			return A`<div
            class="relative border-l border-border ${o === r ? "bg-primary/5" : ""}"
            style="background-image: repeating-linear-gradient(to bottom, var(--color-border) 0 1px, transparent 1px ${on}rem)"
          >
            ${s.map((e) => {
				let t = e.to - e.from < 45, n = d.formatRange(Date.UTC(1970, 0, 1, 0, e.from), Date.UTC(1970, 0, 1, 0, e.to));
				return A`<button
                type="button"
                part="event"
                class="absolute flex cursor-pointer overflow-hidden rounded-ui px-2 py-1 text-left text-xs text-text focus-visible:z-10 focus-visible:outline-2 focus-visible:outline-primary ${t ? "items-center gap-2 py-0" : "flex-col"}"
                style="top: ${y(e.from)}%; height: max(1.375rem, calc(${y(e.to) - y(e.from)}% - 2px)); left: calc(${e.col / e.cols * 100}% + 2px); width: calc(${100 / e.cols}% - 4px); ${pn(e.source)}"
                aria-label="${e.source.title}, ${n}"
                @click=${() => this.#u("event-click", { event: e.source })}
              >
                <span class="truncate font-semibold">${e.source.title}</span>
                <span class="truncate tabular-nums opacity-80">${n}</span>
              </button>`;
			})}
          </div>`;
		})}
        ${v ? A`<div part="now" class="pointer-events-none absolute right-0 left-0 z-10 flex items-center" style="top: ${y(g)}%" aria-hidden="true">
              <span class="w-20 shrink-0 pr-1 text-right whitespace-nowrap"
                ><span class="rounded-full bg-primary px-1.5 py-0.5 text-xs font-semibold text-surface tabular-nums">${f(g)}</span></span
              >
              <span class="h-0.5 flex-1 bg-primary"></span>
            </div>` : N}
      </div>
    </div>`;
	}
}, hn = (e) => A`<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d=${e}></path></svg>`;
customElements.get("ui-calendar") || customElements.define("ui-calendar", mn);
// src/components/modal/modal.js
var gn = {
	sm: "max-w-md",
	md: "max-w-xl",
	lg: "max-w-3xl"
}, _n = {
	default: "border-t-primary",
	success: "border-t-success",
	danger: "border-t-danger",
	warning: "border-t-warning"
}, vn = {
	default: "text-primary",
	success: "text-success",
	danger: "text-danger",
	warning: "text-warning"
}, yn = {
	default: "bg-primary/15",
	success: "bg-success/15",
	danger: "bg-danger/15",
	warning: "bg-warning/15"
}, bn = {
	between: "flex flex-wrap items-center justify-between gap-3",
	end: "flex flex-wrap items-center justify-end gap-3",
	stretch: "grid auto-cols-fr grid-flow-col gap-3"
}, xn = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: contents;
      }
      dialog::backdrop {
        background: rgb(0 0 0 / 0.55);
      }
      dialog[open] {
        animation: ui-modal-in 160ms ease-out;
      }
      dialog[open]::backdrop {
        animation: ui-modal-fade 160ms ease-out;
      }
      @keyframes ui-modal-in {
        from {
          opacity: 0;
          transform: translateY(8px) scale(0.98);
        }
      }
      @keyframes ui-modal-fade {
        from {
          opacity: 0;
        }
      }
      @media (prefers-reduced-motion: reduce) {
        dialog[open],
        dialog[open]::backdrop {
          animation: none;
        }
      }
      ::slotted([slot='icon']) {
        width: 2.5rem;
        height: 2.5rem;
      }
      :host([actions='stretch']) ::slotted([slot='footer']) {
        width: 100%;
      }
    `];
	static properties = {
		open: {
			type: Boolean,
			reflect: !0
		},
		heading: {
			type: String,
			reflect: !0
		},
		description: {
			type: String,
			reflect: !0
		},
		size: {
			type: String,
			reflect: !0
		},
		tone: {
			type: String,
			reflect: !0
		},
		accent: {
			type: Boolean,
			reflect: !0
		},
		centered: {
			type: Boolean,
			reflect: !0
		},
		divided: {
			type: Boolean,
			reflect: !0
		},
		closable: {
			type: Boolean,
			reflect: !0
		},
		persistent: {
			type: Boolean,
			reflect: !0
		},
		actions: {
			type: String,
			reflect: !0
		},
		_has: { state: !0 }
	};
	constructor() {
		super(), this.open = !1, this.heading = "", this.description = "", this.size = "md", this.tone = "default", this.accent = !1, this.centered = !1, this.divided = !1, this.closable = !1, this.persistent = !1, this.actions = "between", this.returnValue = "", this._has = {
			icon: !1,
			footer: !1,
			body: !1
		}, this.addEventListener("click", this.#t);
	}
	get #e() {
		return this.renderRoot?.querySelector("dialog") ?? null;
	}
	show() {
		this.open = !0;
	}
	close(e = "") {
		this.returnValue = e, this.open = !1;
	}
	updated(e) {
		if (!e.has("open")) return;
		let t = this.#e;
		t && (this.open && !t.open ? (this.returnValue = "", t.showModal()) : !this.open && t.open && t.close(this.returnValue));
	}
	#t = (e) => {
		let t = e.composedPath().find((e) => e instanceof Element && e.hasAttribute("data-modal-close"));
		t && this.close(t.getAttribute("data-modal-close") || "");
	};
	#n = () => {
		this.open = !1, this.dispatchEvent(new CustomEvent("close", {
			detail: { returnValue: this.returnValue },
			bubbles: !0,
			composed: !0
		}));
	};
	#r = (e) => {
		this.persistent && e.preventDefault();
	};
	#i = (e) => {
		e.target === this.#e && !this.persistent && this.close();
	};
	#a = (e) => {
		this._has = {
			...this._has,
			[e.target.name || "body"]: e.target.assignedElements().length > 0
		};
	};
	render() {
		let e = vn[this.tone] ? this.tone : "default", t = this.centered, n = A`<span
      class="inline-flex shrink-0 items-center justify-center ${vn[e]} ${t ? "" : `size-12 rounded-full ${yn[e]}`}"
      ?hidden=${!this._has.icon}
    >
      <slot name="icon" @slotchange=${this.#a}></slot>
    </span>`;
		return A`
      <dialog
        part="dialog"
        class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] overflow-hidden rounded-ui border border-border bg-surface p-0 text-text shadow-2xl ${gn[this.size] ?? gn.md} ${this.accent ? `border-t-2 ${_n[e]}` : ""}"
        aria-labelledby=${this.heading ? "heading" : N}
        aria-describedby=${this.description ? "description" : N}
        @close=${this.#n}
        @cancel=${this.#r}
        @click=${this.#i}
      >
        <div class="relative flex max-h-[inherit] flex-col">
          ${this.closable ? A`<button
                part="close"
                type="button"
                aria-label="Close"
                class="absolute top-4 right-4 z-10 inline-flex size-8 cursor-pointer items-center justify-center rounded-ui text-muted transition-colors hover:bg-muted/10 hover:text-text focus-visible:outline-2 focus-visible:outline-primary motion-reduce:transition-none"
                @click=${() => this.close()}
              >
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                  <path d="M18 6 6 18M6 6l12 12"></path>
                </svg>
              </button>` : N}
          <div
            part="header"
            class="flex gap-4 px-6 ${t ? "flex-col items-center pt-8 text-center" : "items-start pt-6"} ${this.divided ? "border-b border-border pb-5" : ""} ${this._has.body ? "" : "pb-6"} ${this.closable && !t ? "pr-14" : ""}"
          >
            ${n}
            <div class="flex min-w-0 flex-col gap-2">
              ${this.heading ? A`<h2 id="heading" part="heading" class="m-0 text-lg font-semibold">${this.heading}</h2>` : N}
              ${this.description ? A`<p id="description" class="m-0 text-muted">${this.description}</p>` : N}
            </div>
          </div>
          <div part="body" class="flex min-h-0 flex-col gap-5 overflow-y-auto px-6 py-6 ${t ? "text-center" : ""}" ?hidden=${!this._has.body}>
            <slot @slotchange=${this.#a}></slot>
          </div>
          <div part="footer" class="border-t border-border px-6 py-4 ${bn[this.actions] ?? bn.between}" ?hidden=${!this._has.footer}>
            <slot name="footer" @slotchange=${this.#a}></slot>
          </div>
        </div>
      </dialog>
    `;
	}
};
customElements.get("ui-modal") || customElements.define("ui-modal", xn);
// src/components/checkbox/checkbox.js
var Sn = class extends I {
	static formAssociated = !0;
	static shadowRootOptions = {
		...I.shadowRootOptions,
		delegatesFocus: !0
	};
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
    `];
	static properties = {
		checked: {
			type: Boolean,
			reflect: !0
		},
		label: {
			type: String,
			reflect: !0
		},
		description: {
			type: String,
			reflect: !0
		},
		name: {
			type: String,
			reflect: !0
		},
		value: {
			type: String,
			reflect: !0
		},
		required: {
			type: Boolean,
			reflect: !0
		},
		disabled: {
			type: Boolean,
			reflect: !0
		}
	};
	#e = this.attachInternals();
	#t = void 0;
	constructor() {
		super(), this.checked = !1, this.label = "", this.description = "", this.value = "on", this.required = !1, this.disabled = !1;
	}
	connectedCallback() {
		super.connectedCallback(), this.#t ??= this.hasAttribute("checked");
	}
	formResetCallback() {
		this.checked = this.#t ?? !1;
	}
	formDisabledCallback(e) {
		this.disabled = e;
	}
	updated() {
		this.#e.setFormValue(this.checked ? this.value : null);
		let e = this.renderRoot.querySelector("input");
		e && this.#e.setValidity(e.validity, e.validationMessage, e);
	}
	#n = (e) => {
		e.stopPropagation(), this.checked = e.target.checked, this.dispatchEvent(new Event("change", {
			bubbles: !0,
			composed: !0
		}));
	};
	render() {
		return A`
      <label class="flex items-start gap-3 ${this.disabled ? "cursor-not-allowed opacity-60" : "cursor-pointer"}">
        <span class="relative mt-0.5 inline-flex size-5 shrink-0">
          <input
            type="checkbox"
            class="peer absolute inset-0 z-10 m-0 cursor-[inherit] opacity-0"
            name=${K(this.name)}
            .checked=${G(this.checked)}
            ?required=${this.required}
            ?disabled=${this.disabled}
            aria-describedby=${this.description ? "description" : N}
            @change=${this.#n}
          />
          <span
            part="box"
            class="absolute inset-0 rounded-[0.3rem] border border-border bg-surface transition-colors motion-reduce:transition-none peer-checked:border-primary peer-checked:bg-primary peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary"
          ></span>
          <svg
            class="pointer-events-none absolute inset-0 m-auto size-3.5 text-surface opacity-0 peer-checked:opacity-100"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="3.5"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
          >
            <path d="M20 6 9 17l-5-5"></path>
          </svg>
        </span>
        <span class="flex flex-col">
          <span part="label"><slot>${this.label}</slot></span>
          ${this.description ? A`<span id="description" part="description" class="text-sm text-muted">${this.description}</span>` : N}
        </span>
      </label>
    `;
	}
};
customElements.get("ui-checkbox") || customElements.define("ui-checkbox", Sn);
// src/components/radio/radio.js
var Cn = {
	list: "flex flex-col gap-2",
	inline: "flex flex-wrap gap-x-6 gap-y-2",
	card: "grid grid-cols-[repeat(auto-fit,minmax(14rem,1fr))] gap-3",
	segmented: "grid grid-flow-col auto-cols-fr gap-1 rounded-ui border border-border bg-muted/10 p-1"
}, wn = class extends I {
	static formAssociated = !0;
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
    `];
	static properties = {
		label: {
			type: String,
			reflect: !0
		},
		name: {
			type: String,
			reflect: !0
		},
		value: { type: String },
		variant: {
			type: String,
			reflect: !0
		},
		required: {
			type: Boolean,
			reflect: !0
		},
		disabled: {
			type: Boolean,
			reflect: !0
		}
	};
	#e = this.attachInternals();
	#t = void 0;
	constructor() {
		super(), this.label = "", this.value = void 0, this.variant = "list", this.required = !1, this.disabled = !1, this.#e.role = "radiogroup", this.addEventListener("click", this.#i), this.addEventListener("keydown", this.#a);
	}
	connectedCallback() {
		super.connectedCallback(), this.#t ??= this.getAttribute("value") ?? void 0;
	}
	get radios() {
		return [...this.querySelectorAll("ui-radio")];
	}
	formResetCallback() {
		this.value = this.#t;
	}
	formDisabledCallback(e) {
		this.disabled = e;
	}
	#n = () => {
		let e = this.radios, t = e.filter((e) => !e.disabled && !this.disabled), n = t.find((e) => e.value === this.value) ?? t[0];
		for (let t of e) t.toggleAttribute("checked", t.value === this.value), t.setAttribute("variant", this.variant), t.tabIndex = t === n ? 0 : -1, t.toggleAttribute("group-disabled", this.disabled);
		this.#e.setFormValue(this.value ?? null), this.required && !this.value ? this.#e.setValidity({ valueMissing: !0 }, "Please select one of these options.", n) : this.#e.setValidity({});
	};
	updated() {
		this.#e.ariaLabel = this.label || null, this.#e.ariaRequired = String(this.required), this.#n();
	}
	#r(e, t) {
		t && e.focus(), e.value !== this.value && (this.value = e.value, this.dispatchEvent(new Event("change", {
			bubbles: !0,
			composed: !0
		})));
	}
	#i = (e) => {
		if (this.disabled) return;
		let t = this.radios.find((t) => e.composedPath().includes(t));
		t && !t.disabled && this.#r(t, !0);
	};
	#a = (e) => {
		if (this.disabled) return;
		let t = this.radios.filter((e) => !e.disabled), n = t.findIndex((t) => e.composedPath().includes(t));
		if (n < 0) return;
		let r = {
			ArrowDown: 1,
			ArrowRight: 1,
			ArrowUp: -1,
			ArrowLeft: -1
		}[e.key];
		r ? (e.preventDefault(), this.#r(t[(n + r + t.length) % t.length], !0)) : e.key === " " && (e.preventDefault(), this.#r(t[n], !1));
	};
	render() {
		return A`
      ${this.label ? A`<div part="label" class="mb-2 text-sm font-semibold">${this.label}</div>` : N}
      <div part="options" role="presentation" class=${Cn[this.variant] ?? Cn.list}>
        <slot @slotchange=${this.#n}></slot>
      </div>
    `;
	}
}, Tn = {
	on: "border-primary bg-primary/10",
	off: "border-border hover:bg-muted/10"
}, En = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
        outline: none;
      }
      :host(:focus-visible) [part='option'] {
        outline: 2px solid var(--color-primary);
        outline-offset: 2px;
      }
    `];
	static properties = {
		value: {
			type: String,
			reflect: !0
		},
		label: {
			type: String,
			reflect: !0
		},
		description: {
			type: String,
			reflect: !0
		},
		disabled: {
			type: Boolean,
			reflect: !0
		},
		checked: {
			type: Boolean,
			reflect: !0
		},
		variant: {
			type: String,
			reflect: !0
		}
	};
	#e = this.attachInternals();
	constructor() {
		super(), this.value = "", this.label = "", this.description = "", this.disabled = !1, this.checked = !1, this.#e.role = "radio";
	}
	updated() {
		this.#e.ariaChecked = String(this.checked), this.#e.ariaDisabled = String(this.disabled || this.hasAttribute("group-disabled"));
	}
	render() {
		let e = this.variant === "card", t = this.disabled || this.hasAttribute("group-disabled");
		return this.variant === "segmented" ? A`<div
        part="option"
        class="rounded-ui px-3 py-2 text-center font-medium transition-colors motion-reduce:transition-none ${this.checked ? "bg-surface text-text shadow-sm" : "text-muted hover:text-text"} ${t ? "cursor-not-allowed opacity-60" : "cursor-pointer"}"
      >
        <slot>${this.label}</slot>
      </div>` : A`<div
      part="option"
      class="flex items-start gap-3 rounded-ui transition-colors motion-reduce:transition-none ${e ? `border p-4 ${this.checked ? Tn.on : Tn.off}` : ""} ${t ? "cursor-not-allowed opacity-60" : "cursor-pointer"}"
    >
      <span
        part="dot"
        class="mt-0.5 inline-flex size-5 shrink-0 items-center justify-center rounded-full border ${this.checked ? "border-primary bg-primary" : "border-border bg-surface"} ${e ? "self-center" : ""}"
      >
        <span class="size-2 rounded-full bg-surface" ?hidden=${!this.checked}></span>
      </span>
      <span class="flex flex-col gap-0.5">
        <span class="font-medium ${e && this.checked ? "text-primary" : ""}"><slot>${this.label}</slot></span>
        ${this.description ? A`<span class="text-sm text-muted">${this.description}</span>` : N}
      </span>
    </div>`;
	}
};
customElements.get("ui-radio-group") || customElements.define("ui-radio-group", wn), customElements.get("ui-radio") || customElements.define("ui-radio", En);
// src/components/chart/chart.js
var Dn = {
	top: "justify-end",
	bottom: "justify-center"
}, On = 7, kn = 12, An = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: flex;
        flex-direction: column;
        gap: 1rem;
        height: 16rem;
      }
    `];
	static properties = {
		labels: { type: Array },
		series: { type: Array },
		type: {
			type: String,
			reflect: !0
		},
		horizontal: {
			type: Boolean,
			reflect: !0
		},
		stacked: {
			type: Boolean,
			reflect: !0
		},
		min: {
			type: Number,
			reflect: !0
		},
		legend: {
			type: String,
			reflect: !0
		},
		label: {
			type: String,
			reflect: !0
		},
		locale: {
			type: String,
			reflect: !0
		},
		_size: { state: !0 }
	};
	#e = new ResizeObserver(([e]) => {
		let { width: t, height: n } = e.contentRect;
		(t !== this._size.width || n !== this._size.height) && (this._size = {
			width: t,
			height: n
		});
	});
	constructor() {
		super(), this.labels = [], this.series = [], this.type = "bar", this.horizontal = !1, this.stacked = !1, this.min = 0, this.legend = void 0, this.label = "Chart", this.locale = void 0, this._size = {
			width: 0,
			height: 0
		};
	}
	disconnectedCallback() {
		super.disconnectedCallback(), this.#e.disconnect();
	}
	firstUpdated() {
		this.#e.observe(this.renderRoot.querySelector("[data-plot]"));
	}
	render() {
		let e = Array.isArray(this.labels) ? this.labels : [], t = (Array.isArray(this.series) ? this.series : []).map((t, n) => ({
			label: t.label,
			color: z(t, n),
			values: e.map((e, n) => Number(t.values?.[n]) || 0)
		})), n = Dn[this.legend] ? V(t, Dn[this.legend]) : N, r = new Intl.NumberFormat(this.locale).format;
		return A`
      ${this.legend === "top" ? n : N}
      <div data-plot class="relative min-h-0 flex-1">
        <svg part="chart" class="absolute inset-0 block size-full overflow-visible" aria-hidden="true">
          ${this.#t(e, t, r)}
        </svg>
      </div>
      ${this.legend === "bottom" ? n : N}
      <table class="sr-only">
        <caption>${this.label}</caption>
        <tr>
          <th scope="col"></th>
          ${t.map((e) => A`<th scope="col">${e.label}</th>`)}
        </tr>
        ${e.map((e, n) => A`<tr>
            <th scope="row">${e}</th>
            ${t.map((e) => A`<td>${r(e.values[n])}</td>`)}
          </tr>`)}
      </table>
    `;
	}
	#t(e, t, n) {
		let { width: r, height: i } = this._size, a = e.length;
		if (!r || !i || !a || !t.length) return N;
		let o = this.stacked && t.length > 1, s = e.map((e, n) => t.reduce((e, t) => e + t.values[n], 0)), c = Math.max(...o ? s : t.flatMap((e) => e.values)), l = Number.isFinite(this.min) ? this.min : 0, u = it(l, Math.max(c, l)), d = u[u.length - 1], f = this.horizontal && this.type === "bar", p = f ? e : u.map(n), m = {
			left: Math.max(...p.map((e) => String(e).length)) * On + 12,
			right: this.type === "bar" ? 8 : 16,
			top: kn,
			bottom: 26
		}, h = m.left, g = Math.max(h + 1, r - m.right), _ = m.top, v = Math.max(_ + 1, i - m.bottom), y = (e) => (Math.min(Math.max(e, l), d) - l) / (d - l), b = (e) => v - y(e) * (v - _), x = (e) => h + y(e) * (g - h), ee = u.map((e) => f ? j`<line x1=${x(e)} x2=${x(e)} y1=${_} y2=${v} stroke="var(--color-border)" stroke-dasharray="4 4"></line>
            <text x=${x(e)} y=${v + kn + 8} text-anchor="middle">${n(e)}</text>` : j`<line x1=${h} x2=${g} y1=${b(e)} y2=${b(e)} stroke="var(--color-border)" stroke-dasharray="4 4"></line>
            <text x=${h - 10} y=${b(e)} dy="0.35em" text-anchor="end">${n(e)}</text>`), S, C;
		if (this.type === "bar") {
			let n = (f ? v - _ : g - h) / a, r = n * .6, i = o || t.length === 1 ? r : r / t.length, s = e.map((e, t) => (f ? _ : h) + n * t + (n - r) / 2);
			S = t.map((e, n) => e.values.map((r, a) => {
				let c = o ? t.slice(0, n).reduce((e, t) => e + t.values[a], 0) : l, u = o ? c + r : r, d = s[a] + (o ? 0 : n * i);
				if (f) {
					let t = x(c);
					return j`<rect x=${t} y=${d} width=${Math.max(0, x(u) - t)} height=${i} fill=${e.color}></rect>`;
				}
				let p = b(c), m = b(u);
				return j`<rect x=${d} y=${m} width=${i} height=${Math.max(0, p - m)} fill=${e.color}></rect>`;
			})), C = e.map((e, t) => f ? j`<text x=${h - 10} y=${s[t] + r / 2} dy="0.35em" text-anchor="end">${e}</text>` : j`<text x=${s[t] + r / 2} y=${v + kn + 8} text-anchor="middle">${e}</text>`);
		} else {
			let n = e.map((e, t) => a > 1 ? h + (g - h) * t / (a - 1) : (h + g) / 2), r = e.map(() => 0), i = t.map((e) => {
				let t = e.values.map((e, t) => o ? r[t] + e : e), i = vt(n.map((e, n) => [e, b(t[n])])), s = o ? vt(n.map((e, t) => [e, b(r[t])]).reverse()).replace(/^M/, "L") : `L${n[a - 1]},${b(l)} L${n[0]},${b(l)}`;
				return r = t, {
					color: e.color,
					line: i,
					area: `${i} ${s} Z`
				};
			});
			S = [this.type === "area" ? i.map((e) => j`<path d=${e.area} fill=${e.color} fill-opacity="0.18"></path>`) : N, i.map((e) => j`<path d=${e.line} fill="none" stroke=${e.color} stroke-width="2" stroke-linejoin="round"></path>`)], C = e.map((e, t) => j`<text x=${n[t]} y=${v + kn + 8} text-anchor="middle">${e}</text>`);
		}
		return j`
      <g fill="var(--color-muted)" font-size=${kn}>${ee}${C}</g>
      ${S}
    `;
	}
};
customElements.get("ui-chart") || customElements.define("ui-chart", An);
// src/components/funnel/funnel.js
var jn = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
      }
    `];
	static properties = {
		steps: { type: Array },
		legend: {
			type: Boolean,
			reflect: !0
		},
		label: {
			type: String,
			reflect: !0
		},
		locale: {
			type: String,
			reflect: !0
		}
	};
	constructor() {
		super(), this.steps = [], this.legend = !1, this.label = "Funnel", this.locale = void 0;
	}
	render() {
		let e = (Array.isArray(this.steps) ? this.steps : []).map((e, t) => ({
			...e,
			value: Math.max(0, Number(e.value) || 0),
			color: z(e, t)
		})), t = Math.max(1, ...e.map((e) => e.value)), n = new Intl.NumberFormat(this.locale).format;
		return A`
      <ol part="list" aria-label=${this.label} class="m-0 flex list-none flex-col items-center gap-3 p-0">
        ${e.map((e) => A`<li
            part="bar"
            class="flex min-w-12 items-center justify-center px-2 py-1.5 text-sm font-semibold text-white tabular-nums"
            style="width: ${e.value / t * 100}%; background: ${e.color}"
          >
            <span class="sr-only">${e.label}: </span>${n(e.value)}
          </li>`)}
      </ol>
      ${this.legend ? V(e) : ""}
    `;
	}
};
customElements.get("ui-funnel") || customElements.define("ui-funnel", jn);
// src/components/radial-bars/radial-bars.js
var Mn = 75, Nn = 135, Pn = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 1.5rem;
      }
    `];
	static properties = {
		items: { type: Array },
		thickness: {
			type: Number,
			reflect: !0
		},
		legend: {
			type: Boolean,
			reflect: !0
		},
		label: {
			type: String,
			reflect: !0
		}
	};
	constructor() {
		super(), this.items = [], this.thickness = 6, this.legend = !1, this.label = "Chart";
	}
	render() {
		let e = (Array.isArray(this.items) ? this.items : []).map((e, t) => ({
			...e,
			value: B(e.value),
			color: z(e, t)
		})), t = this.thickness, n = e.map((e, n) => {
			let r = 50 - t / 2 - n * (t + 2);
			return r <= t / 2 ? "" : j`
        <circle cx="50" cy="50" r=${r} fill="none" stroke-width=${t} pathLength="100" transform="rotate(${Nn} 50 50)"
          stroke="var(--color-muted)" stroke-opacity="0.25" stroke-dasharray="${Mn} 100"></circle>
        <circle cx="50" cy="50" r=${r} fill="none" stroke-width=${t} pathLength="100" transform="rotate(${Nn} 50 50)"
          stroke=${e.color} stroke-dasharray="${Mn * e.value / 100} 100"></circle>
      `;
		}), r = e.map((e) => `${e.label} ${Math.round(e.value)}%`).join(", ");
		return A`
      <div part="chart" role="img" aria-label="${this.label}: ${r}" class="relative aspect-square w-48 max-w-full">
        <svg viewBox="0 0 100 100" class="block size-full" aria-hidden="true">${n}</svg>
        <div class="absolute inset-0 flex flex-col items-center justify-center text-center"><slot></slot></div>
      </div>
      ${this.legend ? V(e) : ""}
    `;
	}
};
customElements.get("ui-radial-bars") || customElements.define("ui-radial-bars", Pn);
// src/components/polar-chart/polar-chart.js
var Fn = 45, In = (e, t) => {
	let n = e * Math.PI / 180;
	return [50 + t * Math.cos(n), 50 + t * Math.sin(n)];
}, Ln = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 1.5rem;
      }
    `];
	static properties = {
		segments: { type: Array },
		legend: {
			type: Boolean,
			reflect: !0
		},
		label: {
			type: String,
			reflect: !0
		}
	};
	constructor() {
		super(), this.segments = [], this.legend = !1, this.label = "Chart";
	}
	render() {
		let e = (Array.isArray(this.segments) ? this.segments : []).map((e, t) => ({
			...e,
			value: Math.max(0, Number(e.value) || 0),
			color: z(e, t)
		})), t = e.length, n = it(0, Math.max(1, ...e.map((e) => e.value)), 5), r = n[n.length - 1], i = 360 / Math.max(t, 1), a = (e) => -90 + e * i, o = (e) => e / r * Fn, s = j`
      ${n.slice(1).map((e) => j`<circle cx="50" cy="50" r=${o(e)} fill="none" stroke="var(--color-border)" stroke-width="0.4"></circle>`)}
      ${e.map((e, t) => j`<line x1="50" y1="50" x2=${In(a(t), Fn)[0]} y2=${In(a(t), Fn)[1]} stroke="var(--color-border)" stroke-width="0.4"></line>`)}
    `, c = e.map((e, n) => {
			let r = o(e.value), s = +(i > 180);
			return j`<path d=${t === 1 ? `M50,${50 - r} A${r},${r} 0 1 1 49.99,${50 - r} Z` : `M50,50 L${In(a(n), r)} A${r},${r} 0 ${s} 1 ${In(a(n + 1), r)} Z`} fill=${e.color} fill-opacity="0.75" stroke="var(--color-surface)" stroke-width="0.6"></path>`;
		}), l = n.slice(1).map((e) => j`<text x="50" y=${50 - o(e)} dy="1.8" text-anchor="middle">${e}</text>`), u = e.map((e) => `${e.label} ${e.value}`).join(", ");
		return A`
      <div part="chart" role="img" aria-label="${this.label}: ${u}" class="aspect-square w-48 max-w-full">
        <svg viewBox="0 0 100 100" class="block size-full overflow-visible" aria-hidden="true">
          ${s}${c}
          <g fill="var(--color-muted)" font-size="5">${l}</g>
        </svg>
      </div>
      ${this.legend ? V(e) : ""}
    `;
	}
};
customElements.get("ui-polar-chart") || customElements.define("ui-polar-chart", Ln);
// src/components/combobox/combobox.js
var Rn = A`<svg class="size-4 shrink-0 opacity-70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
  <path d="m6 9 6 6 6-6"></path>
</svg>`, zn = class extends I {
	static formAssociated = !0;
	static shadowRootOptions = {
		...I.shadowRootOptions,
		delegatesFocus: !0
	};
	static styles = [...I.styles, o`
      :host {
        display: block;
        position: relative;
      }
    `];
	static properties = {
		label: {
			type: String,
			reflect: !0
		},
		description: {
			type: String,
			reflect: !0
		},
		name: {
			type: String,
			reflect: !0
		},
		value: { type: String },
		placeholder: {
			type: String,
			reflect: !0
		},
		searchPlaceholder: {
			type: String,
			reflect: !0,
			attribute: "search-placeholder"
		},
		emptyText: {
			type: String,
			reflect: !0,
			attribute: "empty-text"
		},
		open: {
			type: Boolean,
			reflect: !0
		},
		required: {
			type: Boolean,
			reflect: !0
		},
		disabled: {
			type: Boolean,
			reflect: !0
		},
		status: {
			type: String,
			reflect: !0
		},
		message: {
			type: String,
			reflect: !0
		},
		_options: { state: !0 },
		_query: { state: !0 },
		_active: { state: !0 }
	};
	#e = this.attachInternals();
	#t = new MutationObserver(() => this.#r());
	#n = () => {};
	constructor() {
		super(), this.label = "", this.description = "", this.value = void 0, this.placeholder = "Select…", this.searchPlaceholder = "Search…", this.emptyText = "No results", this.open = !1, this.required = !1, this.disabled = !1, this.status = "none", this.message = "", this._options = [], this._query = "", this._active = 0;
	}
	connectedCallback() {
		super.connectedCallback(), this.#r(), this.#t.observe(this, {
			childList: !0,
			subtree: !0,
			characterData: !0,
			attributeFilter: [
				"selected",
				"disabled",
				"value",
				"label",
				"data-avatar"
			]
		}), document.addEventListener("pointerdown", this.#l);
	}
	disconnectedCallback() {
		super.disconnectedCallback(), this.#t.disconnect(), document.removeEventListener("pointerdown", this.#l), this.#n();
	}
	#r() {
		this._options = [...this.querySelectorAll("option")].map((e) => ({
			value: e.value,
			label: e.textContent?.trim() ?? "",
			disabled: e.disabled,
			selected: e.hasAttribute("selected"),
			avatar: e.getAttribute("data-avatar")
		})), this.value === void 0 && (this.value = this.#i());
	}
	#i() {
		return this._options.find((e) => e.selected)?.value ?? "";
	}
	formResetCallback() {
		this.value = this.#i();
	}
	formDisabledCallback(e) {
		this.disabled = e;
	}
	get #a() {
		let e = this._query.trim().toLowerCase();
		return this._options.filter((t) => !t.disabled && (!e || t.label.toLowerCase().includes(e)));
	}
	updated(e) {
		this.#e.setFormValue(this.value ?? "");
		let t = this.renderRoot.querySelector("#control");
		this.required && !this.value ? this.#e.setValidity({ valueMissing: !0 }, "Please select an item in the list.", t ?? void 0) : this.#e.setValidity({}), e.has("open") && (this.#n(), this.open && (this.#n = Ie(this.renderRoot.querySelector("[part=popup]"), this.renderRoot.querySelector("#control")), this.renderRoot.querySelector("[part=search]")?.focus())), e.has("_active") && this.renderRoot.querySelector(`#option-${this._active}`)?.scrollIntoView({ block: "nearest" });
	}
	#o() {
		if (this.disabled) return;
		this._query = "";
		let e = this.#a.findIndex((e) => e.value === this.value);
		this._active = Math.max(0, e), this.open = !0;
	}
	#s(e = !1) {
		this.open = !1, e && this.renderRoot.querySelector("#control")?.focus();
	}
	#c(e) {
		let t = e.value !== this.value;
		this.value = e.value, this.#s(!0), t && this.dispatchEvent(new Event("change", {
			bubbles: !0,
			composed: !0
		}));
	}
	#l = (e) => {
		this.open && !e.composedPath().includes(this) && this.#s();
	};
	#u = (e) => {
		(e.key === "ArrowDown" || e.key === "ArrowUp") && (e.preventDefault(), this.#o());
	};
	#d = (e) => {
		let t = this.#a, n = t.length - 1;
		if (e.key === "ArrowDown") this._active = Math.min(n, this._active + 1);
		else if (e.key === "ArrowUp") this._active = Math.max(0, this._active - 1);
		else if (e.key === "Home" && e.ctrlKey) this._active = 0;
		else if (e.key === "End" && e.ctrlKey) this._active = n;
		else if (e.key === "Enter") t[this._active] && this.#c(t[this._active]);
		else if (e.key === "Escape") this.#s(!0);
		else if (e.key === "Tab") this.#s();
		else return;
		e.key !== "Tab" && e.preventDefault();
	};
	#f(e) {
		return A`${e.avatar === null ? N : A`<ui-avatar size="sm" name=${e.label} src=${e.avatar || N} aria-hidden="true"></ui-avatar>`}<span
        class="truncate"
        >${e.label}</span
      >`;
	}
	render() {
		let e = q[this.status] ? this.status : "none", t = [this.description && "description", this.message && "message"].filter(Boolean).join(" ") || N, n = this._options.find((e) => e.value === this.value && this.value !== ""), r = this.#a, i = A`<div><button
        id="control"
        part="field"
        type="button"
        class="${jt} ${q[e]} w-full cursor-pointer text-left disabled:cursor-not-allowed disabled:opacity-60"
        ?disabled=${this.disabled}
        aria-haspopup="listbox"
        aria-expanded=${String(this.open)}
        aria-invalid=${e === "error" ? "true" : N}
        aria-describedby=${t}
        @click=${() => this.open ? this.#s() : this.#o()}
        @keydown=${this.#u}
      >
        <span class="${Nt} flex items-center gap-3">${n ? this.#f(n) : A`<span class="text-muted">${this.placeholder}</span>`}</span>
        ${Rn}
      </button>
      <div part="popup" popover="manual" class=${Le}>
        <input
          part="search"
          type="text"
          role="combobox"
          autocomplete="off"
          class="w-full rounded-ui border border-border bg-surface px-3 py-2 text-text outline-none placeholder:text-muted focus-visible:outline-2 focus-visible:outline-primary"
          placeholder=${this.searchPlaceholder}
          aria-label=${this.searchPlaceholder}
          aria-controls="listbox"
          aria-expanded="true"
          aria-autocomplete="list"
          aria-activedescendant=${r.length ? `option-${this._active}` : N}
          .value=${this._query}
          @input=${(e) => {
			this._query = e.target.value, this._active = 0;
		}}
          @keydown=${this.#d}
        />
        <ul id="listbox" role="listbox" aria-label=${this.label || this.placeholder} class="m-0 mt-2 max-h-72 list-none overflow-y-auto p-0">
          ${r.map((e, t) => A`<li
              id="option-${t}"
              part="option"
              role="option"
              aria-selected=${String(e.value === this.value)}
              class="flex cursor-pointer items-center gap-3 rounded-ui px-2 py-2 ${t === this._active ? "bg-primary/10" : ""} ${e.value === this.value ? "font-semibold text-primary" : ""}"
              @pointerenter=${() => this._active = t}
              @click=${() => this.#c(e)}
            >
              ${this.#f(e)}
            </li>`)}
          ${r.length ? N : A`<li class="px-2 py-2 text-muted" role="presentation">${this.emptyText}</li>`}
        </ul>
      </div>
      </div>
      <div hidden><slot></slot></div>`;
		return Ft({
			label: this.label,
			description: this.description,
			message: this.message,
			status: e,
			field: i
		});
	}
};
customElements.get("ui-combobox") || customElements.define("ui-combobox", zn);
// src/components/date-picker/date-picker.js
var X = 864e5, Z = (e) => {
	let t = /^(\d{4})-(\d{2})-(\d{2})$/.exec(e ?? "");
	return t ? Date.UTC(+t[1], t[2] - 1, +t[3]) : null;
}, Bn = (e) => new Date(e).toISOString().slice(0, 10), Vn = (e, t) => {
	let n = new Date(e), r = Date.UTC(n.getUTCFullYear(), n.getUTCMonth() + t, 1), i = new Date(Date.UTC(n.getUTCFullYear(), n.getUTCMonth() + t + 1, 0)).getUTCDate();
	return r + (Math.min(n.getUTCDate(), i) - 1) * X;
}, Hn = () => {
	let e = /* @__PURE__ */ new Date();
	return Date.UTC(e.getFullYear(), e.getMonth(), e.getDate());
}, Un = "inline-flex size-9 cursor-pointer items-center justify-center rounded-ui text-text hover:bg-muted/10 focus-visible:outline-2 focus-visible:outline-primary", Wn = A`<svg class="size-5 shrink-0 opacity-70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
  <rect x="3" y="4" width="18" height="18" rx="2"></rect><path d="M16 2v4M8 2v4M3 10h18"></path>
</svg>`, Gn = class extends I {
	static formAssociated = !0;
	static shadowRootOptions = {
		...I.shadowRootOptions,
		delegatesFocus: !0
	};
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
    `];
	static properties = {
		label: {
			type: String,
			reflect: !0
		},
		description: {
			type: String,
			reflect: !0
		},
		name: {
			type: String,
			reflect: !0
		},
		value: { type: String },
		placeholder: {
			type: String,
			reflect: !0
		},
		min: {
			type: String,
			reflect: !0
		},
		max: {
			type: String,
			reflect: !0
		},
		weekStart: {
			type: Number,
			reflect: !0,
			attribute: "week-start"
		},
		today: {
			type: String,
			reflect: !0
		},
		locale: {
			type: String,
			reflect: !0
		},
		iconPosition: {
			type: String,
			reflect: !0,
			attribute: "icon-position"
		},
		open: {
			type: Boolean,
			reflect: !0
		},
		required: {
			type: Boolean,
			reflect: !0
		},
		disabled: {
			type: Boolean,
			reflect: !0
		},
		status: {
			type: String,
			reflect: !0
		},
		message: {
			type: String,
			reflect: !0
		},
		_focus: { state: !0 }
	};
	#e = this.attachInternals();
	#t = void 0;
	#n = !1;
	#r = () => {};
	constructor() {
		super(), this.label = "", this.description = "", this.value = "", this.placeholder = "Select a date", this.min = "", this.max = "", this.weekStart = 1, this.today = "", this.locale = void 0, this.iconPosition = "end", this.open = !1, this.required = !1, this.disabled = !1, this.status = "none", this.message = "", this._focus = 0;
	}
	connectedCallback() {
		super.connectedCallback(), this.#t ??= this.getAttribute("value") ?? "", document.addEventListener("pointerdown", this.#u);
	}
	disconnectedCallback() {
		super.disconnectedCallback(), document.removeEventListener("pointerdown", this.#u), this.#r();
	}
	formResetCallback() {
		this.value = this.#t ?? "";
	}
	formDisabledCallback(e) {
		this.disabled = e;
	}
	get #i() {
		return Z(this.today) ?? Hn();
	}
	#a(e) {
		let t = Z(this.min), n = Z(this.max);
		return (t === null || e >= t) && (n === null || e <= n);
	}
	updated(e) {
		if (e.has("open") && (this.#r(), this.open)) {
			let e = this.renderRoot.querySelector("[part=popup]");
			this.#r = Ie(e, this.renderRoot.querySelector("#control"), { matchWidth: !1 });
		}
		this.#e.setFormValue(this.value || "");
		let t = this.renderRoot.querySelector("#control");
		this.required && !this.value ? this.#e.setValidity({ valueMissing: !0 }, "Please choose a date.", t ?? void 0) : this.#e.setValidity({}), this.#n && (this.#n = !1, this.renderRoot.querySelector(`[data-date="${Bn(this._focus)}"]`)?.focus());
	}
	#o() {
		this.disabled || (this._focus = Z(this.value) ?? this.#i, this.open = !0, this.#n = !0);
	}
	#s(e = !1) {
		this.open = !1, e && this.renderRoot.querySelector("#control")?.focus();
	}
	#c(e) {
		if (!this.#a(e)) return;
		let t = Bn(e), n = t !== this.value;
		this.value = t, this.#s(!0), n && this.dispatchEvent(new Event("change", {
			bubbles: !0,
			composed: !0
		}));
	}
	#l(e, t = !0) {
		this._focus = e, this.#n = t;
	}
	#u = (e) => {
		this.open && !e.composedPath().includes(this) && this.#s();
	};
	#d = (e) => {
		let t = this._focus, n = (new Date(t).getUTCDay() - this.weekStart + 7) % 7, r = {
			ArrowLeft: t - X,
			ArrowRight: t + X,
			ArrowUp: t - 7 * X,
			ArrowDown: t + 7 * X,
			Home: t - n * X,
			End: t + (6 - n) * X,
			PageUp: Vn(t, e.shiftKey ? -12 : -1),
			PageDown: Vn(t, e.shiftKey ? 12 : 1)
		};
		e.key in r && (e.preventDefault(), this.#l(r[e.key]));
	};
	#f = (e) => {
		e.key === "Escape" && (e.preventDefault(), this.#s(!0));
	};
	#p() {
		let e = new Date(this._focus), t = e.getUTCFullYear(), n = e.getUTCMonth(), r = Date.UTC(t, n, 1), i = (new Date(r).getUTCDay() - this.weekStart + 7) % 7, a = r - i * X, o = new Date(Date.UTC(t, n + 1, 0)).getUTCDate(), s = Math.ceil((i + o) / 7), c = Z(this.value), l = this.#i, u = (e) => new Intl.DateTimeFormat(this.locale, {
			timeZone: "UTC",
			...e
		}), d = u({ weekday: "short" }), f = u({ weekday: "long" }), p = u({ dateStyle: "full" });
		return A`
      <div class="flex items-center justify-between gap-2 pb-2">
        <button type="button" class=${Un} aria-label="Previous month" @click=${() => this.#l(Vn(this._focus, -1), !1)}>
          <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
        </button>
        <h2 id="month" class="m-0 text-base font-semibold" aria-live="polite">${u({
			month: "long",
			year: "numeric"
		}).format(r)}</h2>
        <button type="button" class=${Un} aria-label="Next month" @click=${() => this.#l(Vn(this._focus, 1), !1)}>
          <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
        </button>
      </div>
      <table role="grid" aria-labelledby="month" class="w-full border-collapse text-center text-sm" @keydown=${this.#d}>
        <thead>
          <tr>
            ${Array.from({ length: 7 }, (e, t) => {
			let n = a + t * X;
			return A`<th scope="col" class="pb-1 font-semibold text-muted"><abbr title=${f.format(n)} class="no-underline">${d.format(n)}</abbr></th>`;
		})}
          </tr>
        </thead>
        <tbody>
          ${Array.from({ length: s }, (e, t) => A`<tr>
              ${Array.from({ length: 7 }, (e, r) => {
			let i = a + (t * 7 + r) * X, o = new Date(i).getUTCMonth() !== n, s = i === c;
			return A`<td class="p-0.5">
                  <button
                    part="day"
                    type="button"
                    data-date=${Bn(i)}
                    tabindex=${i === this._focus ? 0 : -1}
                    class="inline-flex size-9 cursor-pointer items-center justify-center rounded-ui tabular-nums transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-primary disabled:cursor-not-allowed disabled:opacity-40 ${s ? "bg-primary font-semibold text-surface" : "hover:bg-muted/10"} ${o && !s ? "text-muted" : ""} ${i === l && !s ? "bg-primary/10 font-semibold text-primary" : ""}"
                    aria-label=${p.format(i)}
                    aria-pressed=${String(s)}
                    aria-current=${i === l ? "date" : N}
                    ?disabled=${!this.#a(i)}
                    @click=${() => this.#c(i)}
                  >
                    ${new Date(i).getUTCDate()}
                  </button>
                </td>`;
		})}
            </tr>`)}
        </tbody>
      </table>
    `;
	}
	render() {
		let e = q[this.status] ? this.status : "none", t = [this.description && "description", this.message && "message"].filter(Boolean).join(" ") || N, n = Z(this.value), r = n === null ? this.placeholder : new Intl.DateTimeFormat(this.locale, {
			timeZone: "UTC",
			dateStyle: "medium"
		}).format(n), i = this.iconPosition === "start", a = A`<div>
      <button
        id="control"
        part="field"
        type="button"
        class="${jt} ${q[e]} w-full cursor-pointer text-left disabled:cursor-not-allowed disabled:opacity-60"
        ?disabled=${this.disabled}
        aria-haspopup="dialog"
        aria-expanded=${String(this.open)}
        aria-invalid=${e === "error" ? "true" : N}
        aria-describedby=${t}
        @click=${() => this.open ? this.#s() : this.#o()}
      >
        ${i ? Wn : N}<span class=${Nt}><span class=${n === null ? "text-muted" : ""}>${r}</span></span>${i ? N : Wn}
      </button>
      <div part="popup" role="dialog" aria-modal="false" aria-label="Choose date" popover="manual" class="${Le} w-max" @keydown=${this.#f}>
        ${this.open ? this.#p() : N}
      </div>
    </div>`;
		return Ft({
			label: this.label,
			description: this.description,
			message: this.message,
			status: e,
			field: a
		});
	}
};
customElements.get("ui-date-picker") || customElements.define("ui-date-picker", Gn);
// src/components/phone-input/phone-input.js
var Kn = [
	[
		"US",
		"1",
		"United States"
	],
	[
		"CA",
		"1",
		"Canada"
	],
	[
		"AR",
		"54",
		"Argentina"
	],
	[
		"AU",
		"61",
		"Australia"
	],
	[
		"BR",
		"55",
		"Brazil"
	],
	[
		"CN",
		"86",
		"China"
	],
	[
		"DE",
		"49",
		"Germany"
	],
	[
		"ES",
		"34",
		"Spain"
	],
	[
		"FR",
		"33",
		"France"
	],
	[
		"GB",
		"44",
		"United Kingdom"
	],
	[
		"ID",
		"62",
		"Indonesia"
	],
	[
		"IN",
		"91",
		"India"
	],
	[
		"IT",
		"39",
		"Italy"
	],
	[
		"JP",
		"81",
		"Japan"
	],
	[
		"MX",
		"52",
		"Mexico"
	],
	[
		"NL",
		"31",
		"Netherlands"
	],
	[
		"PH",
		"63",
		"Philippines"
	],
	[
		"PL",
		"48",
		"Poland"
	],
	[
		"PT",
		"351",
		"Portugal"
	],
	[
		"SE",
		"46",
		"Sweden"
	]
].map(([e, t, n]) => ({
	code: e,
	dial: t,
	name: n
})), qn = (e) => String.fromCodePoint(...[...e.toUpperCase()].map((e) => 127397 + e.charCodeAt(0))), Jn = class extends I {
	static formAssociated = !0;
	static shadowRootOptions = {
		...I.shadowRootOptions,
		delegatesFocus: !0
	};
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
    `];
	static properties = {
		label: {
			type: String,
			reflect: !0
		},
		description: {
			type: String,
			reflect: !0
		},
		name: {
			type: String,
			reflect: !0
		},
		value: { type: String },
		country: {
			type: String,
			reflect: !0
		},
		countries: { type: Array },
		placeholder: {
			type: String,
			reflect: !0
		},
		required: {
			type: Boolean,
			reflect: !0
		},
		disabled: {
			type: Boolean,
			reflect: !0
		},
		status: {
			type: String,
			reflect: !0
		},
		message: {
			type: String,
			reflect: !0
		},
		_national: { state: !0 }
	};
	#e = this.attachInternals();
	#t = void 0;
	constructor() {
		super(), this.label = "", this.description = "", this.value = "", this.country = "US", this.countries = Kn, this.placeholder = "", this.required = !1, this.disabled = !1, this.status = "none", this.message = "", this._national = "";
	}
	connectedCallback() {
		super.connectedCallback(), this.#t ??= {
			value: this.getAttribute("value") ?? "",
			country: this.getAttribute("country") ?? "US"
		};
	}
	formResetCallback() {
		this.country = this.#t?.country ?? "US", this.value = this.#t?.value ?? "";
	}
	formDisabledCallback(e) {
		this.disabled = e;
	}
	get #n() {
		return this.countries.find((e) => e.code === this.country) ?? this.countries[0];
	}
	willUpdate(e) {
		if (e.has("value") && this.value !== this.#r()) {
			let e = String(this.value ?? "").replace(/\D/g, ""), t = this.countries.filter((t) => e.startsWith(t.dial)), n = Math.max(0, ...t.map((e) => e.dial.length)), r = t.filter((e) => e.dial.length === n), i = r.find((e) => e.code === this.country) ?? r[0];
			i ? (this.country = i.code, this._national = e.slice(i.dial.length)) : this._national = e;
		}
	}
	#r() {
		let e = this._national.replace(/\D/g, "");
		return e ? `+${this.#n?.dial ?? ""}${e}` : "";
	}
	updated() {
		this.#e.setFormValue(this.value || "");
		let e = this.renderRoot.querySelector("input");
		e && this.#e.setValidity(e.validity, e.validationMessage, e);
	}
	#i() {
		this.value = this.#r(), this.dispatchEvent(new Event("change", {
			bubbles: !0,
			composed: !0
		}));
	}
	render() {
		let e = q[this.status] ? this.status : "none", t = [this.description && "description", this.message && "message"].filter(Boolean).join(" ") || void 0, n = this.#n, r = A`<div part="field" class="${jt} ${q[e]} gap-0 px-0">
      <span class="relative flex items-center gap-2 self-stretch border-r border-border pr-3 pl-3">
        <span aria-hidden="true" class="text-lg leading-none">${n ? qn(n.code) : ""}</span>
        <span aria-hidden="true" class="tabular-nums">+${n?.dial}</span>
        ${Rn}
        <select
          part="country"
          class="absolute inset-0 cursor-pointer opacity-0 disabled:cursor-not-allowed"
          aria-label="Country code"
          ?disabled=${this.disabled}
          @change=${(e) => {
			e.stopPropagation(), this.country = e.target.value, this.#i();
		}}
        >
          ${this.countries.map((e) => A`<option value=${e.code} ?selected=${e.code === this.country}>${e.name} (+${e.dial})</option>`)}
        </select>
      </span>
      <input
        id="control"
        part="control"
        type="tel"
        autocomplete="tel-national"
        inputmode="tel"
        class="${Nt} px-3"
        placeholder=${this.placeholder || N}
        .value=${G(this._national)}
        ?required=${this.required}
        ?disabled=${this.disabled}
        aria-invalid=${e === "error" ? "true" : N}
        aria-describedby=${K(t)}
        @input=${(e) => {
			this._national = e.target.value, this.value = this.#r();
		}}
        @change=${(e) => {
			e.stopPropagation(), this.#i();
		}}
      />
    </div>`;
		return Ft({
			label: this.label,
			description: this.description,
			message: this.message,
			status: e,
			field: r
		});
	}
};
customElements.get("ui-phone-input") || customElements.define("ui-phone-input", Jn);
// src/components/dropzone/dropzone.js
var Yn = {
	pdf: "bg-danger",
	doc: "bg-info",
	docx: "bg-info",
	xls: "bg-success",
	xlsx: "bg-success",
	csv: "bg-success",
	jpg: "bg-primary",
	jpeg: "bg-primary",
	png: "bg-primary",
	gif: "bg-primary",
	svg: "bg-primary",
	webp: "bg-primary",
	mp4: "bg-warning",
	mov: "bg-warning",
	zip: "bg-muted"
}, Xn = (e) => {
	let t = [
		"B",
		"KB",
		"MB",
		"GB"
	], n = Number(e) || 0, r = 0;
	for (; n >= 1024 && r < t.length - 1;) n /= 1024, r++;
	return `${r ? n.toFixed(1) : n} ${t[r]}`;
}, Zn = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
    `];
	static properties = {
		name: {
			type: String,
			reflect: !0
		},
		size: {
			type: Number,
			reflect: !0
		},
		status: {
			type: String,
			reflect: !0
		},
		progress: {
			type: Number,
			reflect: !0
		},
		message: {
			type: String,
			reflect: !0
		},
		removable: {
			type: Boolean,
			reflect: !0
		}
	};
	constructor() {
		super(), this.name = "", this.size = 0, this.status = "none", this.progress = 0, this.message = "", this.removable = !1;
	}
	render() {
		let e = (this.name.split(".").pop() ?? "").toLowerCase(), t = this.status === "uploading", n = B(this.progress);
		return A`<div part="item" class="flex items-center gap-4 rounded-ui border border-border px-4 py-3">
      <span class="relative inline-flex h-9 w-7 shrink-0 rounded-sm border border-muted/50" aria-hidden="true">
        <span class="absolute -bottom-0.5 -left-2 rounded-sm px-1 text-[0.625rem] leading-4 font-bold text-white uppercase ${Yn[e] ?? "bg-muted"}"
          >${e.slice(0, 4) || "file"}</span
        >
      </span>
      <div class="flex min-w-0 flex-1 flex-col gap-1.5">
        <div class="flex items-baseline gap-4">
          <span class="min-w-0 flex-1 truncate font-semibold">${this.name}</span>
          ${this.status === "error" ? A`<span class="shrink-0 text-sm text-danger" role="alert">${this.message || "Upload failed"}</span>` : A`<span class="shrink-0 text-sm text-muted">${Xn(this.size)}</span>`}
        </div>
        ${t ? A`<div
              class="h-1 overflow-hidden rounded-full bg-muted/25"
              role="progressbar"
              aria-label="Uploading ${this.name}"
              aria-valuemin="0"
              aria-valuemax="100"
              aria-valuenow=${n}
            >
              <div class="h-full bg-primary transition-[width] motion-reduce:transition-none" style="width: ${n}%"></div>
            </div>` : N}
      </div>
      ${this.status === "success" ? A`<span class="sr-only">Uploaded</span>` : N}
      ${this.removable ? A`<button
            part="remove"
            type="button"
            aria-label="Remove ${this.name}"
            class="inline-flex size-8 shrink-0 cursor-pointer items-center justify-center rounded-ui text-muted hover:bg-muted/10 hover:text-text focus-visible:outline-2 focus-visible:outline-primary"
            @click=${() => this.dispatchEvent(new CustomEvent("remove", {
			bubbles: !0,
			composed: !0
		}))}
          >
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
              <path d="M18 6 6 18M6 6l12 12"></path>
            </svg>
          </button>` : N}
    </div>`;
	}
}, Qn = (e, t) => !t || t.split(",").map((e) => e.trim().toLowerCase()).some((t) => t.startsWith(".") ? e.name.toLowerCase().endsWith(t) : t.endsWith("/*") ? e.type.startsWith(t.slice(0, -1)) : e.type === t), $n = class extends I {
	static formAssociated = !0;
	static shadowRootOptions = {
		...I.shadowRootOptions,
		delegatesFocus: !0
	};
	static styles = [...I.styles, o`
      :host {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
      }
    `];
	static properties = {
		name: {
			type: String,
			reflect: !0
		},
		accept: {
			type: String,
			reflect: !0
		},
		multiple: {
			type: Boolean,
			reflect: !0
		},
		maxSize: {
			type: Number,
			reflect: !0,
			attribute: "max-size"
		},
		heading: {
			type: String,
			reflect: !0
		},
		hint: {
			type: String,
			reflect: !0
		},
		required: {
			type: Boolean,
			reflect: !0
		},
		disabled: {
			type: Boolean,
			reflect: !0
		},
		_entries: { state: !0 },
		_over: { state: !0 }
	};
	#e = this.attachInternals();
	constructor() {
		super(), this.accept = "", this.multiple = !1, this.maxSize = 0, this.heading = "Drop files here or click to upload", this.hint = "", this.required = !1, this.disabled = !1, this._entries = [], this._over = !1;
	}
	get files() {
		return this._entries.filter((e) => !e.error).map((e) => e.file);
	}
	formResetCallback() {
		this._entries = [];
	}
	formDisabledCallback(e) {
		this.disabled = e;
	}
	updated() {
		let e = this.files, t = new FormData();
		this.name && e.forEach((e) => t.append(this.name, e)), this.#e.setFormValue(e.length ? t : null);
		let n = this.renderRoot.querySelector("input");
		this.required && !e.length ? this.#e.setValidity({ valueMissing: !0 }, "Please choose a file.", n ?? void 0) : this.#e.setValidity({});
	}
	#t(e) {
		let t = [...e].map((e) => ({
			file: e,
			error: Qn(e, this.accept) ? this.maxSize && e.size > this.maxSize ? `Larger than ${Xn(this.maxSize)}` : "" : "File type not accepted"
		}));
		t.length && (this._entries = this.multiple ? [...this._entries, ...t] : t.slice(0, 1), this.#r());
	}
	#n(e) {
		this._entries = this._entries.filter((t, n) => n !== e), this.#r(), this.renderRoot.querySelector("input")?.focus();
	}
	#r() {
		this.dispatchEvent(new CustomEvent("change", {
			detail: { files: this.files },
			bubbles: !0,
			composed: !0
		}));
	}
	#i = (e) => {
		e.preventDefault(), this._over = !1, !this.disabled && e.dataTransfer && this.#t(e.dataTransfer.files);
	};
	#a = (e) => {
		e.preventDefault(), this.disabled || (this._over = !0);
	};
	render() {
		return A`
      <div
        part="zone"
        class="relative flex flex-col items-center justify-center gap-2 rounded-ui border border-dashed px-6 py-10 text-center transition-colors motion-reduce:transition-none focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary ${this._over ? "border-primary bg-primary/5" : "border-border hover:bg-muted/5"} ${this.disabled ? "opacity-60" : ""}"
        @dragover=${this.#a}
        @dragleave=${() => this._over = !1}
        @drop=${this.#i}
      >
        <span class="text-muted">
          <slot name="icon">
            <svg class="size-10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M12 13v8M8 17l4-4 4 4"></path>
              <path d="M20.4 18A5 5 0 0 0 18 8.6h-1.3A8 8 0 1 0 4 16.3"></path>
            </svg>
          </slot>
        </span>
        <span id="heading" class="font-semibold">${this.heading}</span>
        ${this.hint ? A`<span id="hint" class="text-sm text-muted">${this.hint}</span>` : N}
        <div inert class="mt-2 empty:hidden"><slot name="action"></slot></div>
        <input
          type="file"
          class="absolute inset-0 cursor-pointer opacity-0 disabled:cursor-not-allowed"
          accept=${K(this.accept || void 0)}
          ?multiple=${this.multiple}
          ?disabled=${this.disabled}
          aria-labelledby="heading"
          aria-describedby=${this.hint ? "hint" : N}
          @change=${(e) => {
			e.stopPropagation(), this.#t(e.target.files), e.target.value = "";
		}}
          @cancel=${(e) => e.stopPropagation()}
        />
      </div>
      <div part="list" class="flex flex-col gap-2 empty:hidden" aria-live="polite">${this._entries.map((e, t) => A`<ui-file-item
            .name=${e.file.name}
            .size=${e.file.size}
            status=${e.error ? "error" : "none"}
            .message=${e.error}
            removable
            @remove=${() => this.#n(t)}
          ></ui-file-item>`)}<slot name="files"></slot></div>
    `;
	}
};
customElements.get("ui-file-item") || customElements.define("ui-file-item", Zn), customElements.get("ui-dropzone") || customElements.define("ui-dropzone", $n);
// src/components/badge/badge.js
var er = {
	neutral: "bg-muted/15 text-text",
	primary: "bg-primary/15 text-primary",
	success: "bg-success/15 text-success",
	warning: "bg-warning/15 text-warning",
	danger: "bg-danger/15 text-danger",
	info: "bg-info/15 text-info"
}, tr = {
	neutral: "bg-text text-surface",
	primary: "bg-primary text-surface",
	success: "bg-success text-white",
	warning: "bg-warning text-white",
	danger: "bg-danger text-white",
	info: "bg-info text-white"
}, nr = {
	sm: "px-1.5 py-0.5 text-xs",
	md: "px-2.5 py-0.5 text-sm"
}, rr = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: inline-flex;
        vertical-align: middle;
      }
    `];
	static properties = {
		tone: {
			type: String,
			reflect: !0
		},
		solid: {
			type: Boolean,
			reflect: !0
		},
		pill: {
			type: Boolean,
			reflect: !0
		},
		size: {
			type: String,
			reflect: !0
		}
	};
	constructor() {
		super(), this.tone = "neutral", this.solid = !1, this.pill = !1, this.size = "sm";
	}
	render() {
		let e = this.solid ? tr : er;
		return A`<span
      part="badge"
      class="inline-flex items-center gap-1 font-semibold whitespace-nowrap ${this.pill ? "rounded-full" : "rounded-ui"} ${e[this.tone] ?? e.neutral} ${nr[this.size] ?? nr.sm}"
      ><slot></slot
    ></span>`;
	}
};
customElements.get("ui-badge") || customElements.define("ui-badge", rr);
// src/components/avatar-group/avatar-group.js
var ir = {
	sm: "size-8 text-xs",
	md: "size-10 text-sm"
}, ar = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: inline-flex;
        align-items: center;
      }
      ::slotted(*:not(:first-child)) {
        margin-left: -0.5rem;
      }
      ::slotted([hidden]) {
        display: none;
      }
    `];
	static properties = {
		max: {
			type: Number,
			reflect: !0
		},
		size: {
			type: String,
			reflect: !0
		},
		label: {
			type: String,
			reflect: !0
		},
		_hidden: { state: !0 }
	};
	constructor() {
		super(), this.max = 4, this.size = "sm", this.label = "", this._hidden = 0;
	}
	updated(e) {
		this.setAttribute("role", "group"), this.label && this.setAttribute("aria-label", this.label), (e.has("max") || e.has("size")) && this.#e();
	}
	#e = () => {
		let e = [...this.children];
		e.forEach((e, t) => {
			e.setAttribute("size", this.size), e.setAttribute("ring", ""), e.hidden = t >= this.max;
		}), this._hidden = Math.max(0, e.length - this.max);
	};
	render() {
		return A`<slot @slotchange=${this.#e}></slot>${this._hidden ? A`<span
            part="count"
            class="-ml-2 inline-flex items-center justify-center rounded-full bg-muted/25 font-semibold text-text ring-2 ring-surface ${ir[this.size] ?? ir.sm}"
            >+${this._hidden}<span class="sr-only"> more</span></span
          >` : N}`;
	}
};
customElements.get("ui-avatar-group") || customElements.define("ui-avatar-group", ar);
// src/components/data-grid/data-grid.js
var or = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(min(100%, var(--ui-data-grid-min, 12rem)), 1fr));
        gap: 1.5rem 2rem;
      }
    `];
	render() {
		return A`<slot></slot>`;
	}
}, sr = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: flex;
        flex-direction: column;
        gap: 0.375rem;
        min-width: 0;
      }
    `];
	static properties = { label: {
		type: String,
		reflect: !0
	} };
	constructor() {
		super(), this.label = "";
	}
	render() {
		return A`<span part="label" class="text-xs font-semibold tracking-wide text-muted uppercase">${this.label}</span>
      <div part="value" class="flex min-w-0 items-center gap-2"><slot></slot></div>`;
	}
};
customElements.get("ui-data-grid") || customElements.define("ui-data-grid", or), customElements.get("ui-data-grid-item") || customElements.define("ui-data-grid-item", sr);
// src/components/pagination/pagination.js
var cr = "inline-flex h-9 min-w-9 cursor-pointer items-center justify-center rounded-ui px-2 text-sm tabular-nums transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary disabled:cursor-not-allowed disabled:opacity-40", lr = "bg-primary font-semibold text-surface", ur = "text-text hover:bg-muted/10";
function dr(e, t, n = 1) {
	let r = [];
	for (let i = 1; i <= t; i++) i === 1 || i === t || Math.abs(i - e) <= n ? r.push(i) : r[r.length - 1] !== "gap" && r.push("gap");
	return r;
}
var fr = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: inline-flex;
      }
    `];
	static properties = {
		page: {
			type: Number,
			reflect: !0
		},
		pages: {
			type: Number,
			reflect: !0
		},
		siblings: {
			type: Number,
			reflect: !0
		},
		label: {
			type: String,
			reflect: !0
		}
	};
	constructor() {
		super(), this.page = 1, this.pages = 1, this.siblings = 1, this.label = "Pagination";
	}
	#e(e) {
		let t = Math.min(Math.max(1, e), this.pages);
		t !== this.page && (this.page = t, this.dispatchEvent(new CustomEvent("page-change", {
			detail: { page: t },
			bubbles: !0,
			composed: !0
		})));
	}
	render() {
		let e = Math.max(1, this.pages || 1), t = Math.min(Math.max(1, this.page || 1), e), n = (e) => A`<svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d=${e}></path></svg>`;
		return A`<nav part="nav" aria-label=${this.label}>
      <ul class="m-0 flex list-none flex-wrap items-center gap-1 p-0">
        <li>
          <button type="button" class="${cr} ${ur}" aria-label="Previous page" ?disabled=${t <= 1} @click=${() => this.#e(t - 1)}>
            ${n("m15 18-6-6 6-6")}
          </button>
        </li>
        ${dr(t, e, this.siblings).map((e) => e === "gap" ? A`<li class="px-1 text-muted" aria-hidden="true">…</li>` : A`<li>
                <button
                  part="page"
                  type="button"
                  class="${cr} ${e === t ? lr : ur}"
                  aria-label="Page ${e}"
                  aria-current=${e === t ? "page" : N}
                  @click=${() => this.#e(e)}
                >
                  ${e}
                </button>
              </li>`)}
        <li>
          <button type="button" class="${cr} ${ur}" aria-label="Next page" ?disabled=${t >= e} @click=${() => this.#e(t + 1)}>
            ${n("m9 18 6-6-6-6")}
          </button>
        </li>
      </ul>
    </nav>`;
	}
};
customElements.get("ui-pagination") || customElements.define("ui-pagination", fr);
// src/components/table/table.js
var pr = {
	start: "text-left",
	end: "text-right",
	center: "text-center"
}, mr = {
	start: "justify-start",
	end: "justify-end",
	center: "justify-center"
}, hr = "size-4 cursor-pointer accent-primary", gr = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
        container-type: inline-size;
      }
      :host([bordered]) {
        overflow: hidden;
        border: 1px solid var(--color-border);
        border-radius: var(--radius-ui);
        background: var(--color-surface);
        box-shadow: 0 1px 2px rgb(0 0 0 / 0.04);
      }
      :host([bordered]) [part='footer'] {
        background: color-mix(in srgb, var(--color-muted) 4%, transparent);
      }
      :host([bordered]:not([plain])) thead tr {
        border-top: 0;
        background: color-mix(in srgb, var(--color-muted) 9%, transparent);
      }
      :host([striped]) tbody tr:nth-child(even) {
        background: color-mix(in srgb, var(--color-muted) 5%, transparent);
      }
      tbody tr[part='row'] {
        transition: background-color 120ms;
      }
      tbody tr[part='row']:hover {
        background: color-mix(in srgb, var(--color-primary) 6%, transparent);
      }
      @media (prefers-reduced-motion: reduce) {
        tbody tr[part='row'] {
          transition: none;
        }
      }
      :host([gridlines]) th + th,
      :host([gridlines]) td + td {
        border-left: 1px solid var(--color-border);
      }
      @container (max-width: 40rem) {
        :host([responsive]) thead {
          position: absolute;
          width: 1px;
          height: 1px;
          overflow: hidden;
          clip-path: inset(50%);
        }
        :host([responsive]) table,
        :host([responsive]) tbody,
        :host([responsive]) tr,
        :host([responsive]) td {
          display: block;
          width: 100%;
        }
        :host([responsive]) tr {
          padding-block: 0.5rem;
        }
        :host([responsive][gridlines]) td + td {
          border-left: 0;
        }
        :host([responsive]) td {
          display: grid;
          grid-template-columns: minmax(6rem, 35%) 1fr;
          gap: 1rem;
          text-align: left;
          padding: 0.375rem 1.5rem;
        }
        :host([responsive]) td::before {
          content: attr(data-label);
          color: var(--color-muted);
          font-size: 0.75rem;
          font-weight: 600;
          text-transform: uppercase;
          align-self: center;
        }
        :host([responsive]) td > * {
          justify-content: flex-start;
        }
      }
    `];
	static properties = {
		columns: { type: Array },
		rows: { type: Array },
		rowKey: {
			type: String,
			reflect: !0,
			attribute: "row-key"
		},
		selectable: {
			type: Boolean,
			reflect: !0
		},
		searchable: {
			type: Boolean,
			reflect: !0
		},
		search: {
			type: String,
			reflect: !0
		},
		sort: {
			type: String,
			reflect: !0
		},
		sortDirection: {
			type: String,
			reflect: !0,
			attribute: "sort-direction"
		},
		pageSize: {
			type: Number,
			reflect: !0,
			attribute: "page-size"
		},
		pageSizes: {
			type: Array,
			attribute: "page-sizes"
		},
		page: {
			type: Number,
			reflect: !0
		},
		plain: {
			type: Boolean,
			reflect: !0
		},
		responsive: {
			type: Boolean,
			reflect: !0
		},
		bordered: {
			type: Boolean,
			reflect: !0
		},
		striped: {
			type: Boolean,
			reflect: !0
		},
		gridlines: {
			type: Boolean,
			reflect: !0
		},
		label: {
			type: String,
			reflect: !0
		},
		locale: {
			type: String,
			reflect: !0
		},
		selected: { type: Array },
		_has: { state: !0 }
	};
	constructor() {
		super(), this.columns = [], this.rows = [], this.rowKey = "id", this.selectable = !1, this.searchable = !1, this.search = "", this.sort = "", this.sortDirection = "asc", this.pageSize = 0, this.pageSizes = [], this.page = 1, this.plain = !1, this.responsive = !1, this.bordered = !1, this.striped = !1, this.gridlines = !1, this.label = "", this.locale = void 0, this.selected = [], this._has = {
			heading: !1,
			description: !1,
			actions: !1
		};
	}
	connectedCallback() {
		super.connectedCallback(), document.addEventListener("keydown", this.#e);
	}
	disconnectedCallback() {
		super.disconnectedCallback(), document.removeEventListener("keydown", this.#e);
	}
	#e = (e) => {
		this.searchable && e.key.toLowerCase() === "k" && (e.ctrlKey || e.metaKey) && (e.preventDefault(), this.renderRoot.querySelector("[part=search]")?.focus());
	};
	#t(e, t) {
		return String(e[this.rowKey] ?? t);
	}
	get #n() {
		let e = this.search.trim().toLowerCase(), t = (Array.isArray(this.rows) ? this.rows : []).map((e, t) => ({
			row: e,
			id: this.#t(e, t)
		}));
		if (e && (t = t.filter(({ row: t }) => Object.values(t).some((t) => String(t).toLowerCase().includes(e)))), this.sort) {
			let e = this.sortDirection === "desc" ? -1 : 1, n = new Intl.Collator(this.locale, {
				numeric: !0,
				sensitivity: "base"
			}), r = this.sort;
			t = [...t].sort((t, i) => {
				let a = t.row[r], o = i.row[r];
				return typeof a == "number" && typeof o == "number" ? (a - o) * e : n.compare(Array.isArray(a) ? a.join() : String(a ?? ""), Array.isArray(o) ? o.join() : String(o ?? "")) * e;
			});
		}
		return t;
	}
	#r(e) {
		let t = this.sort === e && this.sortDirection === "asc" ? "desc" : "asc";
		this.sort = e, this.sortDirection = t, this.dispatchEvent(new CustomEvent("sort-change", {
			detail: {
				sort: e,
				direction: t
			},
			bubbles: !0,
			composed: !0
		}));
	}
	#i(e) {
		this.selected = e, this.dispatchEvent(new CustomEvent("selection-change", {
			detail: { selected: e },
			bubbles: !0,
			composed: !0
		}));
	}
	#a(e, t = this.pageSize) {
		this.page = e, this.pageSize = t, this.dispatchEvent(new CustomEvent("page-change", {
			detail: {
				page: e,
				pageSize: t
			},
			bubbles: !0,
			composed: !0
		}));
	}
	#o = (e) => {
		this._has = {
			...this._has,
			[e.target.name]: e.target.assignedElements().length > 0
		};
	};
	#s(e, t, n, r) {
		let i = t[e.key], a = e.sub ? t[e.sub] : void 0, o = (e) => a === void 0 ? e : A`<div class="flex min-w-0 flex-col"><span class="truncate">${e}</span><span class="truncate text-xs text-muted">${a}</span></div>`;
		switch (e.type) {
			case "person": return A`<div class="flex min-w-0 items-center gap-3">
          <ui-avatar size=${a === void 0 ? "sm" : "md"} name=${i ?? ""} src=${e.avatar && t[e.avatar] ? t[e.avatar] : N} aria-hidden="true"></ui-avatar>
          ${a === void 0 ? A`<span class="truncate">${i}</span>` : A`<div class="flex min-w-0 flex-col"><span class="truncate font-semibold">${i}</span><span class="truncate text-xs text-muted">${a}</span></div>`}
        </div>`;
			case "badge": return i === void 0 || i === "" ? N : A`<ui-badge tone=${e.tones?.[i] ?? "neutral"} ?solid=${e.solid} ?pill=${e.pill}>${i}</ui-badge>`;
			case "tags": return A`<div class="flex flex-wrap gap-1.5">${(Array.isArray(i) ? i : []).map((e) => A`<ui-badge>${e}</ui-badge>`)}</div>`;
			case "number": return typeof i == "number" ? new Intl.NumberFormat(this.locale, e.format).format(i) : i ?? "";
			case "date": {
				let e = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(i ?? ""));
				return e ? A`<time datetime=${e[0]}>${new Intl.DateTimeFormat(this.locale, {
					dateStyle: "long",
					timeZone: "UTC"
				}).format(Date.UTC(+e[1], e[2] - 1, +e[3]))}</time>` : i ?? "";
			}
			case "progress": {
				let e = B(i);
				return A`<div class="flex items-center gap-3">
          <span class="w-10 text-right tabular-nums">${Math.round(e)}%</span>
          <span class="h-1.5 w-24 overflow-hidden rounded-full bg-muted/20" aria-hidden="true"><span class="block h-full rounded-full bg-primary" style="width: ${e}%"></span></span>
        </div>`;
			}
			case "split": {
				let e = B(i);
				return A`<div class="flex min-w-40 flex-col gap-1" role="img" aria-label="${Math.round(e)}% positive, ${Math.round(100 - e)}% negative">
          <div class="flex justify-between text-xs font-bold tabular-nums">
            <span class="text-success">${Math.round(e)}%</span><span class="text-danger">${Math.round(100 - e)}%</span>
          </div>
          <div class="flex h-2 gap-0.5 overflow-hidden rounded-full">
            <span class="bg-success" style="width: ${e}%"></span><span class="flex-1 bg-danger"></span>
          </div>
        </div>`;
			}
			case "bar": {
				let n = Number(t[e.value ?? ""] ?? 0);
				return A`<div class="relative px-2 py-1">
          <span class="absolute inset-y-0 left-0 rounded-sm bg-primary/15" style="width: ${r.maxBar ? n / r.maxBar * 100 : 0}%" aria-hidden="true"></span>
          <span class="relative">${i}</span>
        </div>`;
			}
			case "link": {
				let n = e.href ? t[e.href] : void 0;
				return o(n ? A`<a href=${n} class="text-primary underline-offset-2 hover:underline focus-visible:outline-2 focus-visible:outline-primary">${i}</a>` : i ?? "");
			}
			case "sparkline": {
				let n = t[e.spark ?? ""] ?? e.spark ?? "line", r = t[e.tone ?? ""] ?? e.tone ?? "primary";
				return A`<ui-sparkline class="inline-block" style="height: 1.75rem; width: 6rem" .values=${Array.isArray(i) ? i : []} type=${n} tone=${r} label="${e.label ?? e.key} trend"></ui-sparkline>`;
			}
			case "select": return A`<select
          class="w-full cursor-pointer rounded-ui border border-transparent bg-transparent py-1.5 pr-2 text-text hover:border-border focus-visible:outline-2 focus-visible:outline-primary"
          aria-label="${e.label ?? e.key}, ${t[this.columns[0]?.key] ?? n}"
          .value=${G(String(i ?? ""))}
          @change=${(r) => {
				t[e.key] = r.target.value, this.dispatchEvent(new CustomEvent("cell-change", {
					detail: {
						row: n,
						key: e.key,
						value: r.target.value
					},
					bubbles: !0,
					composed: !0
				}));
			}}
        >
          ${(e.options ?? []).map((e) => A`<option ?selected=${e === i}>${e}</option>`)}
        </select>`;
			case "slot": return A`<slot name="${n}.${e.key}"></slot>`;
			default: return o(i ?? "");
		}
	}
	render() {
		let e = Array.isArray(this.columns) ? this.columns : [], t = this.#n, n = this.pageSize > 0 ? this.pageSize : t.length || 1, r = Math.max(1, Math.ceil(t.length / n)), i = Math.min(Math.max(1, this.page || 1), r), a = this.pageSize > 0 ? t.slice((i - 1) * n, i * n) : t, o = Math.max(0, ...e.filter((e) => e.type === "bar").flatMap((e) => t.map(({ row: t }) => Number(t[e.value ?? ""] ?? 0)))), s = new Set(this.selected), c = a.map((e) => e.id), l = c.length > 0 && c.every((e) => s.has(e)), u = c.some((e) => s.has(e)), d = (e) => e.align ?? (["number", "progress"].includes(e.type ?? "") ? "end" : "start"), f = this.plain ? "px-3 py-3 text-sm font-semibold" : "px-3 py-2.5 text-xs font-semibold tracking-wide text-muted uppercase";
		return A`
      <div part="toolbar" class="flex flex-wrap items-center justify-between gap-4 px-6 py-5 ${this._has.heading || this._has.description || this._has.actions || this.searchable ? "" : "hidden"}">
        <div class="flex min-w-0 flex-col">
          <span id="heading" class="font-semibold"><slot name="heading" @slotchange=${this.#o}></slot></span>
          <span class="text-sm text-muted"><slot name="description" @slotchange=${this.#o}></slot></span>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          ${this.searchable ? A`<label class="flex h-10 items-center gap-2 rounded-ui border border-border bg-surface px-3 focus-within:outline-2 focus-within:outline-primary">
                <svg class="size-4 text-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.5-3.5"></path></svg>
                <input
                  part="search"
                  type="search"
                  aria-label="Search table"
                  class="w-40 bg-transparent text-sm text-text outline-none"
                  .value=${G(this.search)}
                  @input=${(e) => {
			this.search = e.target.value, this.page = 1;
		}}
                />
                <kbd class="rounded-sm bg-muted/15 px-1.5 text-xs font-semibold text-muted" aria-hidden="true">Ctrl K</kbd>
              </label>` : N}
          <slot name="actions" @slotchange=${this.#o}></slot>
        </div>
      </div>
      <div class="overflow-x-auto">
        <table
          part="table"
          class="w-full border-collapse text-left text-sm text-text"
          aria-labelledby=${this._has.heading ? "heading" : N}
          aria-label=${!this._has.heading && this.label ? this.label : N}
        >
          <thead>
            <tr part="head" class="border-b border-border ${this.plain ? "" : "border-t bg-muted/5"}">
              ${this.selectable ? A`<th class="w-12 px-3 pl-6">
                    <input
                      type="checkbox"
                      class=${hr}
                      aria-label="Select all rows on this page"
                      .checked=${G(l)}
                      .indeterminate=${u && !l}
                      @change=${(e) => this.#i(e.target.checked ? [.../* @__PURE__ */ new Set([...this.selected, ...c])] : this.selected.filter((e) => !c.includes(e)))}
                    />
                  </th>` : N}
              ${e.map((t, n) => {
			let r = this.sort === t.key, i = d(t), a = !this.selectable && n === 0 ? "pl-6" : n === e.length - 1 ? "pr-6" : "";
			return A`<th
                  scope="col"
                  class="${f} ${pr[i]} ${a} whitespace-nowrap"
                  aria-sort=${r ? this.sortDirection === "desc" ? "descending" : "ascending" : N}
                >
                  ${t.sortable ? A`<button
                        type="button"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-sm [text-transform:inherit] hover:text-text focus-visible:outline-2 focus-visible:outline-primary ${r ? "text-text" : ""}"
                        @click=${() => this.#r(t.key)}
                      >
                        ${t.label ?? t.key}
                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                          <path d="m7 9 5-5 5 5" opacity=${r && this.sortDirection === "desc" ? .3 : 1}></path>
                          <path d="m7 15 5 5 5-5" opacity=${r && this.sortDirection === "asc" ? .3 : 1}></path>
                        </svg>
                      </button>` : t.label ?? ""}
                </th>`;
		})}
            </tr>
          </thead>
          <tbody>
            ${a.map(({ row: t, id: n }) => A`<tr part="row" class="border-b border-border last:border-b-0 ${s.has(n) ? "bg-primary/5" : ""}">
                ${this.selectable ? A`<td class="px-3 py-3 pl-6" data-label="Select">
                      <input
                        type="checkbox"
                        class=${hr}
                        aria-label="Select row ${t[e[0]?.key] ?? n}"
                        .checked=${G(s.has(n))}
                        @change=${(e) => this.#i(e.target.checked ? [...this.selected, n] : this.selected.filter((e) => e !== n))}
                      />
                    </td>` : N}
                ${e.map((r, i) => {
			let a = d(r), s = !this.selectable && i === 0 ? "pl-6" : i === e.length - 1 ? "pr-6" : "";
			return A`<td
                    class="px-3 py-3 align-middle ${pr[a]} ${s} ${r.muted ? "text-muted" : ""} ${[
				"number",
				"date",
				"progress"
			].includes(r.type ?? "") ? "whitespace-nowrap tabular-nums" : ""}"
                    data-label=${r.label ?? ""}
                  >
                    ${r.type === "slot" ? A`<div class="flex items-center gap-2 ${mr[a]}">${this.#s(r, t, n, { maxBar: o })}</div>` : this.#s(r, t, n, { maxBar: o })}
                  </td>`;
		})}
              </tr>`)}
            ${a.length ? N : A`<tr>
                  <td colspan=${e.length + +!!this.selectable} class="px-6 py-10 text-center text-muted"><slot name="empty">No results</slot></td>
                </tr>`}
          </tbody>
        </table>
      </div>
      ${this.pageSize > 0 ? A`<div part="footer" class="flex flex-wrap items-center justify-between gap-3 border-t border-border px-6 py-4">
            ${this.pageSizes?.length ? A`<label class="flex items-center gap-2 text-sm">
                  <span class="sr-only">Rows per page</span>
                  <select
                    class="h-9 cursor-pointer rounded-ui border border-border bg-surface px-3 font-semibold text-text focus-visible:outline-2 focus-visible:outline-primary"
                    @change=${(e) => this.#a(1, Number(e.target.value))}
                  >
                    ${this.pageSizes.map((e) => A`<option value=${e} ?selected=${e === this.pageSize}>${e} records</option>`)}
                  </select>
                </label>` : A`<span class="text-sm text-muted">${t.length} records</span>`}
            <ui-pagination page=${i} pages=${r} @page-change=${(e) => {
			e.stopPropagation(), this.#a(e.detail.page);
		}}></ui-pagination>
          </div>` : N}
    `;
	}
};
customElements.get("ui-table") || customElements.define("ui-table", gr);
// src/components/spreadsheet/formula.js
var _r = (e) => [...e.toUpperCase()].reduce((e, t) => e * 26 + t.charCodeAt(0) - 64, 0) - 1, Q = (e) => {
	let t = "";
	for (let n = e + 1; n > 0; n = Math.floor((n - 1) / 26)) t = String.fromCharCode(65 + (n - 1) % 26) + t;
	return t;
}, vr = (e) => {
	let t = /^([A-Z]+)(\d+)$/i.exec(e);
	return t ? {
		row: Number(t[2]) - 1,
		col: _r(t[1])
	} : null;
}, yr = {
	SUM: (e) => e.reduce((e, t) => e + t, 0),
	AVERAGE: (e) => e.length ? e.reduce((e, t) => e + t, 0) / e.length : 0,
	MIN: (e) => e.length ? Math.min(...e) : 0,
	MAX: (e) => e.length ? Math.max(...e) : 0,
	COUNT: (e) => e.length
}, $ = class extends Error {};
function br(e) {
	let t = [], n = /\s*(?:(\d+(?:\.\d+)?)|([A-Z]+\d+(?::[A-Z]+\d+)?)|([A-Z]+)(?=\()|([-+*/(),]))/iy, r;
	for (n.lastIndex = 0; n.lastIndex < e.length && !/^\s*$/.test(e.slice(n.lastIndex));) {
		if (r = n.exec(e), !r) throw new $(`Unexpected "${e.slice(n.lastIndex).trim()[0]}"`);
		r[1] ? t.push({
			type: "num",
			value: Number(r[1])
		}) : r[2] ? t.push({
			type: "ref",
			value: r[2].toUpperCase()
		}) : r[3] ? t.push({
			type: "fn",
			value: r[3].toUpperCase()
		}) : t.push({
			type: "op",
			value: r[4]
		});
	}
	return t;
}
function xr(e, t, n) {
	let r = br(e), i = 0, a = () => r[i], o = (e) => {
		let t = r[i];
		if (!t || e && t.value !== e) throw new $(`Expected ${e ?? "a value"}`);
		return i++, t;
	}, s = () => {
		let e = c();
		for (; a()?.value === "+" || a()?.value === "-";) e = o().value === "+" ? e + c() : e - c();
		return e;
	}, c = () => {
		let e = l();
		for (; a()?.value === "*" || a()?.value === "/";) if (o().value === "*") e *= l();
		else {
			let t = l();
			if (t === 0) throw new $("Division by zero");
			e /= t;
		}
		return e;
	}, l = () => a()?.value === "-" ? (o(), -l()) : a()?.value === "+" ? (o(), l()) : u(), u = () => {
		let e = o();
		if (e.type === "num") return e.value;
		if (e.type === "ref") {
			if (e.value.includes(":")) throw new $("A range needs a function, e.g. SUM");
			return t(e.value);
		}
		if (e.type === "fn") {
			let t = yr[e.value];
			if (!t) throw new $(`Unknown function ${e.value}`);
			o("(");
			let r = [];
			if (a()?.value !== ")") do
				a()?.type === "ref" && a().value.includes(":") ? r.push(...n(o().value)) : r.push(s());
			while (a()?.value === "," && o(","));
			return o(")"), t(r);
		}
		if (e.value === "(") {
			let e = s();
			return o(")"), e;
		}
		throw new $(`Unexpected "${e.value}"`);
	}, d = s();
	if (i < r.length) throw new $(`Unexpected "${r[i].value}"`);
	return d;
}
// src/components/spreadsheet/spreadsheet.js
var Sr = {
	text: "text-left",
	number: "text-right tabular-nums",
	currency: "text-right tabular-nums",
	"signed-currency": "text-right tabular-nums",
	percent: "text-right tabular-nums"
}, Cr = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: flex;
        flex-direction: column;
        min-height: 0;
      }
    `];
	static properties = {
		cells: { type: Array },
		formats: { type: Array },
		widths: { type: Array },
		headerRows: {
			type: Number,
			reflect: !0,
			attribute: "header-rows"
		},
		totalRows: {
			type: Array,
			attribute: "total-rows"
		},
		minRows: {
			type: Number,
			reflect: !0,
			attribute: "min-rows"
		},
		currency: {
			type: String,
			reflect: !0
		},
		locale: {
			type: String,
			reflect: !0
		},
		label: {
			type: String,
			reflect: !0
		},
		readonly: {
			type: Boolean,
			reflect: !0
		},
		_cursor: { state: !0 },
		_anchor: { state: !0 },
		_editing: { state: !0 }
	};
	#e = "";
	#t = !1;
	constructor() {
		super(), this.cells = [], this.formats = [], this.widths = [], this.headerRows = 0, this.totalRows = [], this.minRows = 20, this.currency = "USD", this.locale = void 0, this.label = "Spreadsheet", this.readonly = !1, this._cursor = {
			row: 0,
			col: 0
		}, this._anchor = {
			row: 0,
			col: 0
		}, this._editing = !1;
	}
	get #n() {
		return Math.max(this.formats.length, this.widths.length, ...this.cells.map((e) => e.length), 1);
	}
	get #r() {
		return Math.max(this.minRows, this.cells.length);
	}
	raw(e, t) {
		return this.cells[e]?.[t] ?? "";
	}
	value(e, t, n = /* @__PURE__ */ new Set()) {
		let r = this.raw(e, t);
		if (typeof r == "number") return r;
		let i = String(r);
		if (!i.startsWith("=")) {
			let e = Number(i);
			return i.trim() !== "" && Number.isFinite(e) ? e : i;
		}
		let a = `${e}:${t}`;
		if (n.has(a)) return "#CYCLE";
		n.add(a);
		let o = (e, t) => {
			let r = this.value(e, t, n);
			if (typeof r == "string" && r.startsWith("#")) throw new $(r);
			return typeof r == "number" ? r : 0;
		};
		try {
			let e = xr(i.slice(1), (e) => {
				let t = vr(e);
				return t ? o(t.row, t.col) : 0;
			}, (e) => {
				let [t, r = t] = e.split(":").map(vr);
				if (!t || !r) return [];
				let i = [];
				for (let e = Math.min(t.row, r.row); e <= Math.max(t.row, r.row); e++) for (let a = Math.min(t.col, r.col); a <= Math.max(t.col, r.col); a++) {
					let t = this.value(e, a, n);
					if (typeof t == "string" && t.startsWith("#")) throw new $(t);
					typeof t == "number" && i.push(t);
				}
				return i;
			});
			return Number.isFinite(e) ? e : "#ERR";
		} catch (e) {
			return e instanceof $ && e.message.startsWith("#") ? e.message : "#ERR";
		} finally {
			n.delete(a);
		}
	}
	#i(e, t) {
		if (typeof e != "number") return {
			text: e,
			tone: String(e).startsWith("#") ? "text-danger" : ""
		};
		let n = t === "currency" || t === "signed-currency" ? {
			style: "currency",
			currency: this.currency,
			maximumFractionDigits: 2,
			minimumFractionDigits: 0
		} : t === "percent" ? { style: "percent" } : {};
		return t === "signed-currency" ? {
			text: new Intl.NumberFormat(this.locale, {
				...n,
				signDisplay: "exceptZero"
			}).format(e),
			tone: e > 0 ? "text-success" : e < 0 ? "text-danger" : ""
		} : {
			text: new Intl.NumberFormat(this.locale, n).format(e),
			tone: ""
		};
	}
	setCell(e, t, n) {
		let r = this.cells.map((e) => [...e]);
		for (; r.length <= e;) r.push([]);
		let i = n.trim(), a = Number(i);
		r[e][t] = i !== "" && !i.startsWith("=") && Number.isFinite(a) ? a : n, this.cells = r, this.dispatchEvent(new CustomEvent("cell-change", {
			detail: {
				ref: `${Q(t)}${e + 1}`,
				row: e,
				col: t,
				value: r[e][t]
			},
			bubbles: !0,
			composed: !0
		}));
	}
	get #a() {
		let e = this._anchor, t = this._cursor;
		return {
			top: Math.min(e.row, t.row),
			bottom: Math.max(e.row, t.row),
			left: Math.min(e.col, t.col),
			right: Math.max(e.col, t.col)
		};
	}
	#o(e, t, n) {
		let r = {
			row: Math.min(Math.max(0, e), this.#r - 1),
			col: Math.min(Math.max(0, t), this.#n - 1)
		};
		this._cursor = r, n || (this._anchor = r), this.#t = !0;
		let i = this.#a, a = `${Q(r.col)}${r.row + 1}`, o = i.top === i.bottom && i.left === i.right ? a : `${Q(i.left)}${i.top + 1}:${Q(i.right)}${i.bottom + 1}`;
		this.dispatchEvent(new CustomEvent("selection-change", {
			detail: {
				ref: a,
				range: o
			},
			bubbles: !0,
			composed: !0
		}));
	}
	#s(e) {
		if (this.readonly) return;
		let { row: t, col: n } = this._cursor;
		this.#e = e ?? String(this.raw(t, n)), this._editing = !0;
	}
	#c(e = 0, t = 0) {
		let { row: n, col: r } = this._cursor;
		this.#e !== String(this.raw(n, r)) && this.setCell(n, r, this.#e), this._editing = !1, this.#o(n + e, r + t, !1);
	}
	#l() {
		this._editing = !1, this.#t = !0;
	}
	updated() {
		if (this._editing) {
			let e = this.renderRoot.querySelector("[data-editor]");
			e && this.renderRoot.activeElement !== e && (e.value = this.#e, e.focus(), e.setSelectionRange(e.value.length, e.value.length));
		} else if (this.#t) {
			this.#t = !1;
			let e = this.renderRoot.querySelector("[tabindex=\"0\"][role=gridcell]");
			e?.focus(), e?.scrollIntoView({
				block: "nearest",
				inline: "nearest"
			});
		}
	}
	#u = (e) => {
		if (this._editing) return;
		let { row: t, col: n } = this._cursor, r = {
			ArrowUp: [-1, 0],
			ArrowDown: [1, 0],
			ArrowLeft: [0, -1],
			ArrowRight: [0, 1]
		};
		if (e.key in r) {
			e.preventDefault();
			let [i, a] = r[e.key];
			this.#o(t + i, n + a, e.shiftKey);
		} else if (e.key === "Tab") {
			if (e.shiftKey && n === 0 || !e.shiftKey && n === this.#n - 1) return;
			e.preventDefault(), this.#o(t, n + (e.shiftKey ? -1 : 1), !1);
		} else if (e.key === "Enter" || e.key === "F2") e.preventDefault(), this.#s();
		else if ((e.key === "Delete" || e.key === "Backspace") && !this.readonly) {
			e.preventDefault();
			let r = this.#a, i = this.cells.map((e) => [...e]);
			for (let e = r.top; e <= r.bottom; e++) for (let t = r.left; t <= r.right; t++) i[e] && (i[e][t] = "");
			this.cells = i, this.dispatchEvent(new CustomEvent("cell-change", {
				detail: {
					ref: `${Q(n)}${t + 1}`,
					row: t,
					col: n,
					value: ""
				},
				bubbles: !0,
				composed: !0
			}));
		} else e.key.length !== 1 || e.ctrlKey || e.metaKey || e.altKey || (e.preventDefault(), this.#s(e.key));
	};
	#d = (e) => {
		e.stopPropagation(), this.#e = e.target.value, e.key === "Enter" ? (e.preventDefault(), this.#c(e.shiftKey ? -1 : 1, 0)) : e.key === "Tab" ? (e.preventDefault(), this.#c(0, e.shiftKey ? -1 : 1)) : e.key === "Escape" && (e.preventDefault(), this.#l());
	};
	render() {
		let e = this.#n, t = this.#r, n = this.#a, { row: r, col: i } = this._cursor, a = new Set(this.totalRows ?? []), o = 0, s = 0;
		for (let e = n.top; e <= n.bottom; e++) for (let t = n.left; t <= n.right; t++) {
			let n = this.value(e, t);
			typeof n == "number" && (o += n, s++);
		}
		let c = this.formats[i] ?? "text", l = s ? this.#i(o, c === "text" ? "number" : c === "signed-currency" ? "currency" : c).text : "", u = (e) => `${this.widths[e] ?? (e === 0 ? 14 : 8)}rem`;
		return A`
      <div part="formula-bar" class="flex items-center gap-3 border-b border-border px-4 py-2">
        <output class="min-w-16 rounded-ui bg-muted/10 px-3 py-1 text-center text-sm font-semibold" aria-label="Selected cell">${Q(i)}${r + 1}</output>
        <span class="text-muted" aria-hidden="true">Σ</span>
        <output class="min-w-0 flex-1 truncate font-mono text-sm" aria-label="Cell content">${this.raw(r, i)}</output>
      </div>
      <div part="grid" class="min-h-0 flex-1 overflow-auto contain-inline-size">
        <table
          role="grid"
          aria-label=${this.label}
          aria-rowcount=${t + 1}
          aria-colcount=${e + 1}
          aria-readonly=${this.readonly ? "true" : N}
          class="w-max min-w-full border-separate border-spacing-0 text-sm"
          style="table-layout: fixed"
          @keydown=${this.#u}
        >
          <colgroup>
            <col style="width: 3rem" />
            ${Array.from({ length: e }, (e, t) => A`<col style="width: ${u(t)}" />`)}
          </colgroup>
          <thead>
            <tr>
              <th class="sticky top-0 left-0 z-20 border-r border-b border-border bg-muted/10 backdrop-blur" aria-hidden="true"></th>
              ${Array.from({ length: e }, (e, t) => A`<th
                    scope="col"
                    class="sticky top-0 z-10 border-r border-b border-border py-2 text-center font-medium backdrop-blur ${t >= n.left && t <= n.right ? "bg-primary/15 text-primary" : "bg-muted/10 text-muted"}"
                  >
                    ${Q(t)}
                  </th>`)}
            </tr>
          </thead>
          <tbody>
            ${Array.from({ length: t }, (t, o) => {
			let s = o < this.headerRows, c = a.has(o + 1);
			return A`<tr aria-rowindex=${o + 2}>
                <th
                  scope="row"
                  class="sticky left-0 z-10 border-r border-b border-border py-3 text-center font-mono text-xs font-medium backdrop-blur ${o >= n.top && o <= n.bottom ? "bg-primary/15 text-primary" : "bg-muted/10 text-muted"}"
                >
                  ${o + 1}
                </th>
                ${Array.from({ length: e }, (e, t) => {
				let a = s ? "text" : this.formats[t] ?? "text", l = o === r && t === i, u = o >= n.top && o <= n.bottom && t >= n.left && t <= n.right, { text: d, tone: f } = this.#i(this.value(o, t), a), p = s && (this.formats[t] ?? "text") !== "text" ? "text-right" : Sr[a];
				return A`<td
                    role="gridcell"
                    aria-colindex=${t + 2}
                    aria-selected=${String(u)}
                    tabindex=${l ? 0 : -1}
                    class="relative truncate border-r border-b border-border px-3 py-3 outline-none ${p} ${f} ${s || c ? "bg-muted/5 font-semibold" : "bg-surface"} ${u && !l ? "bg-primary/10" : ""} ${l ? "z-[1] outline-2 -outline-offset-2 outline-primary" : ""}"
                    @click=${(e) => this.#o(o, t, e.shiftKey)}
                    @dblclick=${() => this.#s()}
                  >
                    ${l && this._editing ? A`<input
                          data-editor
                          aria-label="Edit ${Q(t)}${o + 1}"
                          class="absolute inset-0 w-full bg-surface px-3 text-text outline-2 -outline-offset-2 outline-primary ${Sr[a]}"
                          @keydown=${this.#d}
                          @input=${(e) => this.#e = e.target.value}
                          @blur=${() => this._editing && this.#c()}
                        />` : d}
                  </td>`;
			})}
              </tr>`;
		})}
          </tbody>
        </table>
      </div>
      <div part="status" class="flex flex-wrap items-center justify-between gap-3 border-t border-border px-4 py-2">
        <div class="flex items-center gap-1"><slot name="footer"></slot></div>
        <span class="text-sm text-muted" aria-live="polite">${l ? A`Sum <strong class="ml-1 text-text tabular-nums">${l}</strong>` : N}</span>
      </div>
    `;
	}
};
customElements.get("ui-spreadsheet") || customElements.define("ui-spreadsheet", Cr);
// src/components/sidebar/sidebar.js
var wr = {
	default: {
		root: "border-r border-border bg-surface",
		brand: "border-b border-border",
		nav: "p-4",
		footer: "border-t border-border"
	},
	notch: {
		root: "bg-primary/10",
		brand: "pt-6",
		nav: "py-4 pl-4 pr-0",
		footer: ""
	}
}, Tr = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: flex;
        flex-direction: column;
        min-height: 0;
      }
    `];
	static properties = {
		label: {
			type: String,
			reflect: !0
		},
		variant: {
			type: String,
			reflect: !0
		},
		_has: { state: !0 }
	};
	constructor() {
		super(), this.label = "Main", this.variant = "default", this._has = {
			brand: !1,
			footer: !1
		};
	}
	#e = (e) => {
		this._has = {
			...this._has,
			[e.target.name]: e.target.assignedElements().length > 0
		};
	};
	#t = () => {
		for (let e of this.querySelectorAll("ui-nav-item")) e.variant = this.variant;
	};
	updated(e) {
		e.has("variant") && this.#t();
	}
	render() {
		let e = wr[this.variant] ?? wr.default;
		return A`<div class="flex h-full min-h-0 flex-1 flex-col text-text ${e.root}">
      <div part="brand" class="flex items-center justify-between gap-3 px-5 py-4 ${e.brand} ${this._has.brand ? "" : "hidden"}">
        <slot name="brand" @slotchange=${this.#e}></slot>
      </div>
      <nav part="nav" aria-label=${this.label} class="flex min-h-0 flex-1 flex-col gap-1 overflow-y-auto ${e.nav}">
        <slot @slotchange=${this.#t}></slot>
      </nav>
      <div part="footer" class="flex flex-col gap-1 p-4 ${e.footer} ${this._has.footer ? "" : "hidden"}">
        <slot name="footer" @slotchange=${this.#e}></slot>
      </div>
    </div>`;
	}
};
customElements.get("ui-sidebar") || customElements.define("ui-sidebar", Tr);
// src/components/navbar/navbar.js
var Er = 0, Dr = {
	underline: {
		base: "border-b-2 px-2.5 py-3",
		active: "border-primary text-text",
		idle: "border-transparent bg-transparent text-muted hover:text-text"
	},
	tabs: {
		base: "rounded-t-ui px-4 py-2.5",
		active: "bg-muted/15 text-text",
		idle: "bg-transparent text-muted hover:bg-muted/10 hover:text-text"
	},
	pill: {
		base: "rounded-ui px-4 py-2",
		active: "bg-primary/10 text-primary",
		idle: "bg-transparent text-text hover:bg-muted/10"
	}
}, Or = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
        container-type: inline-size;
      }
      .row {
        max-width: var(--ui-navbar-max-width, none);
        margin-inline: auto;
      }
      [part='toggle'] {
        display: none;
      }
      @container (max-width: 48rem) {
        [part='toggle'] {
          display: inline-flex;
          margin-left: auto;
        }
        /* Brand and menu button share the first line; actions wrap under them. */
        .actions {
          order: 1;
          margin-left: 0;
        }
        :host(:not([open])) .links-row {
          display: none;
        }
        :host([inline]) .links-row {
          order: 2;
          flex-basis: 100%;
        }
        .links-row,
        [part='links'] {
          flex-direction: column;
          align-items: stretch;
        }
      }
    `];
	static properties = {
		variant: {
			type: String,
			reflect: !0
		},
		accent: {
			type: Boolean,
			reflect: !0
		},
		inline: {
			type: Boolean,
			reflect: !0
		},
		open: {
			type: Boolean,
			reflect: !0
		},
		label: {
			type: String,
			reflect: !0
		},
		_hasLinks: { state: !0 }
	};
	constructor() {
		super(), this.variant = "underline", this.accent = !1, this.inline = !1, this.open = !1, this.label = "Main", this._hasLinks = !1;
	}
	#e = () => {
		let e = this.querySelectorAll("ui-navbar-link");
		this._hasLinks = e.length > 0;
		for (let t of e) t.variant = this.variant;
	};
	updated(e) {
		e.has("variant") && this.#e();
	}
	#t() {
		this.open = !this.open, this.dispatchEvent(new CustomEvent("toggle", {
			detail: { open: this.open },
			bubbles: !0,
			composed: !0
		}));
	}
	render() {
		let e = this.variant === "tabs", t = A`<div class="links-row flex items-center gap-4 ${this.inline ? "min-w-0 flex-1" : "row"} ${e ? "pt-1" : ""}">
      <nav id="links" part="links" aria-label=${this.label} class="flex min-w-0 flex-1 flex-wrap ${this.inline ? "items-center gap-1" : "items-end"}">
        <slot @slotchange=${this.#e}></slot>
      </nav>
      <slot name="end"></slot>
    </div>`;
		return A`<header class="bg-surface text-text ${e ? "" : "border-b border-border"}">
      ${this.accent ? A`<div class="h-0.5 bg-linear-to-r from-info via-primary to-danger" aria-hidden="true"></div>` : N}
      <div class="${e || this.inline ? "" : "border-b border-border"} px-6">
        <div part="bar" class="row flex min-h-16 flex-wrap items-center gap-x-4 gap-y-2 py-2">
          <slot name="brand"></slot>
          ${this.inline ? t : N}
          <div class="actions ml-auto flex flex-wrap items-center gap-2"><slot name="actions"></slot></div>
          <button
            part="toggle"
            type="button"
            class="${this._hasLinks ? "" : "hidden!"} size-10 cursor-pointer items-center justify-center rounded-ui text-text hover:bg-muted/10 focus-visible:outline-2 focus-visible:outline-primary"
            aria-expanded=${String(this.open)}
            aria-controls="links"
            aria-label="Menu"
            @click=${this.#t}
          >
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
              <path d=${this.open ? "M6 6l12 12M18 6 6 18" : "M4 7h16M4 12h16M4 17h16"}></path>
            </svg>
          </button>
        </div>
      </div>
      ${this.inline ? N : A`<div class="px-6">${t}</div>`}
    </header>`;
	}
}, kr = class extends I {
	static shadowRootOptions = {
		...I.shadowRootOptions,
		delegatesFocus: !0
	};
	static styles = [...I.styles, o`
      :host {
        display: inline-flex;
      }
      ::slotted(svg) {
        width: 1.25rem;
        height: 1.25rem;
        flex-shrink: 0;
      }
    `];
	static properties = {
		href: {
			type: String,
			reflect: !0
		},
		active: {
			type: Boolean,
			reflect: !0
		},
		dropdown: {
			type: Boolean,
			reflect: !0
		},
		variant: {
			type: String,
			reflect: !0
		},
		open: {
			type: Boolean,
			reflect: !0
		},
		_hasPanel: { state: !0 }
	};
	#e = `ui-navbar-panel-${++Er}`;
	#t = null;
	constructor() {
		super(), this.active = !1, this.dropdown = !1, this.open = !1, this._hasPanel = !1, this.variant = "underline";
	}
	#n(e) {
		this.open !== e && (this.open = e, this.dispatchEvent(new CustomEvent("toggle", {
			detail: { open: e },
			bubbles: !0,
			composed: !0
		})));
	}
	#r = (e) => {
		e.composedPath().includes(this) || this.#n(!1);
	};
	#i = (e) => {
		e.key === "Escape" && (this.#n(!1), this.focus());
	};
	#a = (e) => {
		e.composedPath().some((e) => e instanceof HTMLAnchorElement) && this.#n(!1);
	};
	updated(e) {
		if (!e.has("open")) return;
		let t = this.renderRoot.querySelector("[part=panel]");
		this.open && this._hasPanel ? (this.#t = Ie(t, this.closest("ui-navbar") ?? this), document.addEventListener("pointerdown", this.#r), document.addEventListener("keydown", this.#i)) : this.#o();
	}
	#o() {
		this.#t?.(), this.#t = null, document.removeEventListener("pointerdown", this.#r), document.removeEventListener("keydown", this.#i);
	}
	disconnectedCallback() {
		super.disconnectedCallback(), this.#o();
	}
	render() {
		let e = Dr[this.variant] ?? Dr.underline, t = this._hasPanel, n = `inline-flex w-full cursor-pointer items-center gap-2 font-medium whitespace-nowrap no-underline transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary ${e.base} ${this.active || t && this.open ? e.active : e.idle}`, r = A`<slot name="icon"></slot><slot></slot>${this.dropdown || t ? A`<svg class="size-3.5 transition-transform motion-reduce:transition-none ${t && this.open ? "rotate-180" : ""}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"></path></svg>` : N}`;
		return A`${this.href && !t ? A`<a part="link" href=${this.href} class=${n} aria-current=${this.active ? "page" : N}>${r}</a>` : A`<button
          part="link"
          type="button"
          class=${n}
          aria-current=${this.active ? "page" : N}
          aria-expanded=${t ? String(this.open) : N}
          aria-controls=${t ? this.#e : N}
          @click=${t ? () => this.#n(!this.open) : N}
        >
          ${r}
        </button>`}
      <div
        id=${this.#e}
        part="panel"
        popover="manual"
        class="fixed inset-auto m-0 rounded-ui border border-border bg-surface p-6 text-text shadow-lg"
        @click=${this.#a}
      >
        <slot name="panel" @slotchange=${(e) => this._hasPanel = e.target.assignedElements().length > 0}></slot>
      </div>`;
	}
};
customElements.get("ui-navbar") || customElements.define("ui-navbar", Or), customElements.get("ui-navbar-link") || customElements.define("ui-navbar-link", kr);
// src/components/footer/footer.js
var Ar = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
      ::slotted(a) {
        color: var(--color-muted);
        text-decoration: none;
        border-radius: 0.25rem;
        transition: color 150ms;
      }
      ::slotted(a:hover) {
        color: var(--color-text);
      }
      ::slotted(a:focus-visible) {
        outline: 2px solid var(--color-primary);
        outline-offset: 2px;
      }
      @media (prefers-reduced-motion: reduce) {
        ::slotted(a) {
          transition: none;
        }
      }
    `];
	static properties = { label: {
		type: String,
		reflect: !0
	} };
	constructor() {
		super(), this.label = "Footer";
	}
	render() {
		return A`<footer class="border-t border-border px-6 py-6 text-text">
      <div part="inner" class="mx-auto flex flex-wrap items-center justify-between gap-x-8 gap-y-4" style="max-width: var(--ui-footer-max-width, none)">
        <slot name="brand"></slot>
        <div class="flex flex-wrap items-center gap-6">
          <nav part="links" aria-label=${this.label} class="flex flex-wrap gap-x-5 gap-y-2"><slot></slot></nav>
          <slot name="end"></slot>
        </div>
      </div>
    </footer>`;
	}
};
customElements.get("ui-footer") || customElements.define("ui-footer", Ar);
// src/components/grid/grid.js
var jr = {
	none: "gap-0",
	sm: "gap-2",
	md: "gap-4",
	lg: "gap-6",
	xl: "gap-8"
}, Mr = 12, Nr = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
        container: ui-grid / inline-size;
      }
    `];
	static properties = {
		columns: {
			type: Number,
			reflect: !0
		},
		gap: {
			type: String,
			reflect: !0
		}
	};
	constructor() {
		super(), this.columns = Mr, this.gap = "md";
	}
	render() {
		let e = Math.min(Mr, Math.max(1, Math.round(this.columns) || Mr));
		return A`<div
      part="grid"
      class="grid ${jr[this.gap] ?? jr.md}"
      style="grid-template-columns: repeat(${e}, minmax(0, 1fr)); grid-auto-rows: minmax(var(--ui-grid-row-height, auto), auto)"
    >
      <slot></slot>
    </div>`;
	}
}, Pr = Array.from({ length: Mr }, (e, t) => `:host([span="${t + 1}"]) { grid-column: span ${t + 1}; } :host([row-span="${t + 1}"]) { grid-row: span ${t + 1}; }`).join("\n"), Fr = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: flex;
        flex-direction: column;
        min-width: 0;
      }
      ::slotted(*) {
        flex: 1;
      }
      ${a(Pr)}
      /* shortcut: fixed 40rem breakpoint (container queries cannot read a variable); add per-item breakpoints if a layout needs two steps. */
      @container ui-grid (max-width: 40rem) {
        :host {
          grid-column: 1 / -1 !important;
          grid-row: auto !important;
        }
      }
    `];
	static properties = {
		span: {
			type: Number,
			reflect: !0
		},
		rowSpan: {
			type: Number,
			reflect: !0,
			attribute: "row-span"
		}
	};
	constructor() {
		super(), this.span = 1, this.rowSpan = 1;
	}
	render() {
		return A`<slot></slot>`;
	}
};
customElements.get("ui-grid") || customElements.define("ui-grid", Nr), customElements.get("ui-grid-item") || customElements.define("ui-grid-item", Fr);
// src/components/steps/steps.js
var Ir = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
    `];
	static properties = {
		current: {
			type: Number,
			reflect: !0
		},
		orientation: {
			type: String,
			reflect: !0
		},
		label: {
			type: String,
			reflect: !0
		}
	};
	constructor() {
		super(), this.current = 1, this.orientation = "horizontal", this.label = "Progress";
	}
	#e = () => {
		let e = [...this.querySelectorAll(":scope > ui-step")];
		e.forEach((t, n) => {
			let r = n + 1;
			t.index = r, t.last = r === e.length, t.orientation = this.orientation, t.state = r < this.current ? "complete" : r === this.current ? "current" : "upcoming";
		});
	};
	updated() {
		this.#e();
	}
	render() {
		let e = this.orientation === "vertical";
		return A`<div
      part="list"
      role="list"
      aria-label=${this.label}
      class=${e ? "flex flex-col" : "grid grid-flow-col auto-cols-fr gap-3"}
    >
      <slot @slotchange=${this.#e}></slot>
    </div>`;
	}
}, Lr = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
    `];
	static properties = {
		label: {
			type: String,
			reflect: !0
		},
		description: {
			type: String,
			reflect: !0
		},
		state: {
			type: String,
			reflect: !0
		},
		orientation: { type: String },
		index: { type: Number },
		last: { type: Boolean }
	};
	constructor() {
		super(), this.label = "", this.description = "", this.state = "upcoming", this.orientation = "horizontal", this.index = 1, this.last = !1;
	}
	updated(e) {
		e.has("state") && (this.setAttribute("role", "listitem"), this.state === "current" ? this.setAttribute("aria-current", "step") : this.removeAttribute("aria-current"));
	}
	render() {
		let e = this.state === "complete", t = this.state === "current", n = A`<span class="sr-only">${e ? ", complete" : t ? ", current step" : ""}</span>`;
		return this.orientation === "vertical" ? A`<div class="flex gap-4">
      <div class="flex flex-col items-center gap-1">
        <span
          part="marker"
          class="flex size-10 shrink-0 items-center justify-center rounded-full border-2 text-sm font-semibold ${e ? "border-primary bg-primary text-surface" : t ? "border-primary bg-surface text-primary" : "border-border bg-surface text-muted"}"
          aria-hidden="true"
        >
          ${e ? A`<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"></path></svg>` : this.index}
        </span>
        ${this.last ? N : A`<span class="mb-1 min-h-6 w-0.5 flex-1 rounded-full ${e ? "bg-primary" : "bg-border"}" aria-hidden="true"></span>`}
      </div>
      <div class="flex flex-col gap-0.5 pt-1.5 ${this.last ? "" : "pb-6"}">
        <span class="font-semibold ${e || t ? "text-text" : "text-muted"}"><slot>${this.label}</slot>${n}</span>
        ${this.description ? A`<span class="text-sm text-muted">${this.description}</span>` : N}
      </div>
    </div>` : A`<div class="flex flex-col gap-2">
        <span part="marker" class="h-1 rounded-full ${e || t ? "bg-primary" : "bg-border"}" aria-hidden="true"></span>
        <span class="text-sm ${t ? "font-semibold text-text" : e ? "text-text" : "text-muted"}"><slot>${this.label}</slot>${n}</span>
      </div>`;
	}
};
customElements.get("ui-steps") || customElements.define("ui-steps", Ir), customElements.get("ui-step") || customElements.define("ui-step", Lr);
// src/components/divider/divider.js
var Rr = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
    `];
	static properties = { label: {
		type: String,
		reflect: !0
	} };
	constructor() {
		super(), this.label = "";
	}
	connectedCallback() {
		super.connectedCallback(), this.hasAttribute("role") || this.setAttribute("role", "separator");
	}
	render() {
		return A`<div class="flex items-center gap-3">
      <span part="line" class="h-px flex-1 bg-border"></span>
      ${this.label || this.textContent.trim() ? A`<span part="label" class="text-sm text-muted"><slot>${this.label}</slot></span><span part="line" class="h-px flex-1 bg-border"></span>` : N}
    </div>`;
	}
};
customElements.get("ui-divider") || customElements.define("ui-divider", Rr);
// src/components/password-strength/password-strength.js
var zr = [
	"password",
	"12345678",
	"123456789",
	"qwerty",
	"qwertyui",
	"letmein",
	"welcome",
	"iloveyou",
	"admin",
	"abc12345",
	"passw0rd",
	"football",
	"monkey",
	"dragon"
];
function Br(e, t = []) {
	let n = e ?? "", r = n.toLowerCase(), i = t.flatMap((e) => String(e).toLowerCase().split(/[\s@._-]+/)).filter((e) => e.length >= 3);
	return [
		{
			id: "length",
			label: "At least 8 characters",
			ok: n.length >= 8
		},
		{
			id: "case",
			label: "Upper and lower case letters",
			ok: /[a-z]/.test(n) && /[A-Z]/.test(n)
		},
		{
			id: "number",
			label: "At least one number",
			ok: /\d/.test(n)
		},
		{
			id: "symbol",
			label: "At least one symbol",
			ok: /[^A-Za-z0-9\s]/.test(n)
		},
		{
			id: "personal",
			label: "Not common, and not your name or email",
			ok: n.length > 0 && !zr.some((e) => r.includes(e)) && !i.some((e) => r.includes(e))
		}
	];
}
var Vr = [
	{
		label: "Not set",
		bars: 0,
		tone: ""
	},
	{
		label: "Weak",
		bars: 1,
		tone: "bg-danger"
	},
	{
		label: "Fair",
		bars: 2,
		tone: "bg-warning"
	},
	{
		label: "Good",
		bars: 3,
		tone: "bg-info"
	},
	{
		label: "Strong",
		bars: 4,
		tone: "bg-success"
	}
], Hr = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
    `];
	static properties = {
		for: {
			type: String,
			reflect: !0
		},
		value: { type: String },
		personal: { type: Array },
		label: {
			type: String,
			reflect: !0
		}
	};
	#e = null;
	constructor() {
		super(), this.for = "", this.value = "", this.personal = [], this.label = "Password strength";
	}
	#t = () => {
		this.value = this.#e?.value ?? "";
	};
	#n() {
		this.#e?.removeEventListener("input", this.#t);
		let e = this.getRootNode();
		this.#e = this.for ? e.getElementById?.(this.for) ?? null : null, this.#e?.addEventListener("input", this.#t), this.#e && this.#t();
	}
	connectedCallback() {
		super.connectedCallback(), queueMicrotask(() => this.#n());
	}
	disconnectedCallback() {
		super.disconnectedCallback(), this.#e?.removeEventListener("input", this.#t), this.#e = null;
	}
	updated(e) {
		e.has("for") && e.get("for") !== void 0 && this.#n();
	}
	render() {
		let e = Br(this.value, Array.isArray(this.personal) ? this.personal : []), t = e.filter((e) => e.ok).length, n = this.value ? Vr[t <= 2 ? 1 : t - 1] : Vr[0];
		return A`<div class="flex flex-col gap-4">
      <div class="flex items-end justify-between gap-4">
        <span class="text-xs font-semibold tracking-wider text-muted uppercase">${this.label}</span>
        <span part="level" class="text-2xl font-bold ${this.value ? "text-text" : "text-muted"}" aria-live="polite">${n.label}</span>
      </div>
      <div
        part="meter"
        class="grid grid-cols-4 gap-1.5"
        role="meter"
        aria-label=${this.label}
        aria-valuemin="0"
        aria-valuemax="4"
        aria-valuenow=${n.bars}
        aria-valuetext=${n.label}
      >
        ${[
			0,
			1,
			2,
			3
		].map((e) => A`<span class="h-1.5 rounded-full transition-colors motion-reduce:transition-none ${e < n.bars ? n.tone : "bg-border"}"></span>`)}
      </div>
      <ul part="rules" class="m-0 flex list-none flex-col p-0">
        ${e.map((e, t) => A`<li class="flex items-center gap-3 py-2.5 ${t ? "border-t border-border" : ""}">
            <span
              class="flex size-6 shrink-0 items-center justify-center rounded-full border transition-colors motion-reduce:transition-none ${e.ok ? "border-success bg-success text-surface" : "border-border"}"
              aria-hidden="true"
            >
              ${e.ok ? A`<svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"></path></svg>` : N}
            </span>
            <span class=${e.ok ? "text-text" : "text-muted"}>${e.label}<span class="sr-only">${e.ok ? ": met" : ": not met"}</span></span>
          </li>`)}
      </ul>
      <slot name="hint"></slot>
    </div>`;
	}
};
customElements.get("ui-password-strength") || customElements.define("ui-password-strength", Hr);
// src/components/auth-layout/auth-layout.js
var Ur = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
        container-type: inline-size;
      }
      .layout {
        min-height: var(--ui-auth-min-height, 100dvh);
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        grid-template-rows: auto 1fr;
        grid-template-areas: 'header' 'main';
      }
      [part='header'] {
        grid-area: header;
      }
      [part='main'] {
        grid-area: main;
      }
      [part='aside'] {
        grid-area: aside;
        display: none;
      }
      :host([has-aside][stack-aside]) .layout {
        grid-template-rows: auto 1fr auto;
        grid-template-areas: 'header' 'main' 'aside';
      }
      :host([has-aside][stack-aside]) [part='aside'] {
        display: block;
      }
      ::slotted(img[slot='aside']) {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
      }
      ::slotted([slot='aside']) {
        min-height: 100%;
      }
      @container (min-width: 56rem) {
        :host([has-aside]) .layout {
          grid-template-rows: auto 1fr;
          grid-template-columns: minmax(0, 1fr) var(--ui-auth-aside-width, minmax(0, 1fr));
          grid-template-areas: 'header aside' 'main aside';
        }
        :host([has-aside][header='page']) .layout {
          grid-template-areas: 'header header' 'main aside';
        }
        :host([has-aside][aside-position='start']) .layout {
          grid-template-columns: var(--ui-auth-aside-width, minmax(0, 1fr)) minmax(0, 1fr);
          grid-template-areas: 'aside header' 'aside main';
        }
        :host([has-aside][aside-position='start'][header='page']) .layout {
          grid-template-areas: 'header header' 'aside main';
        }
        :host([has-aside]) [part='aside'] {
          display: block;
        }
      }
    `];
	static properties = {
		brandPosition: {
			type: String,
			reflect: !0,
			attribute: "brand-position"
		},
		header: {
			type: String,
			reflect: !0
		},
		asidePosition: {
			type: String,
			reflect: !0,
			attribute: "aside-position"
		},
		inset: {
			type: Boolean,
			reflect: !0
		},
		card: {
			type: Boolean,
			reflect: !0
		},
		stackAside: {
			type: Boolean,
			reflect: !0,
			attribute: "stack-aside"
		},
		_has: { state: !0 }
	};
	constructor() {
		super(), this.brandPosition = "top", this.header = "column", this.asidePosition = "end", this.inset = !1, this.card = !1, this.stackAside = !1, this._has = {
			brand: !1,
			"header-end": !1,
			top: !1,
			footer: !1
		};
	}
	#e = (e) => {
		let t = e.target.assignedElements().length > 0;
		e.target.name === "aside" ? this.toggleAttribute("has-aside", t) : this._has = {
			...this._has,
			[e.target.name]: t
		};
	};
	render() {
		let e = this.brandPosition !== "form", t = A`<slot name="brand" @slotchange=${this.#e}></slot>`;
		return A`<div class="layout bg-surface text-text">
      <div part="header" class="flex flex-wrap items-center justify-between gap-4 px-6 pt-6 @lg:px-10 ${e && this._has.brand || this._has["header-end"] ? "" : "hidden"}">
        ${e ? t : A`<span></span>`}
        <div class="text-sm text-muted"><slot name="header-end" @slotchange=${this.#e}></slot></div>
      </div>
      <div part="main" class="flex flex-col px-6 py-8 @lg:px-10">
        <div class="${this._has.top ? "" : "hidden"}"><slot name="top" @slotchange=${this.#e}></slot></div>
        <div class="flex flex-1 flex-col items-center justify-center gap-6 py-6">
          ${e ? "" : A`<div class="flex justify-center">${t}</div>`}
          <div
            part="form"
            class="w-full ${this.card ? "rounded-ui border border-border bg-surface p-8 shadow-sm" : ""}"
            style="max-width: var(--ui-auth-form-width, 26rem)"
          >
            <slot></slot>
          </div>
          <div class="text-center text-sm text-muted ${this._has.footer ? "" : "hidden"}"><slot name="footer" @slotchange=${this.#e}></slot></div>
        </div>
      </div>
      <div part="aside" class="relative overflow-hidden ${this.inset ? "p-5" : ""}">
        <slot name="aside" @slotchange=${this.#e}></slot>
      </div>
    </div>`;
	}
};
customElements.get("ui-auth-layout") || customElements.define("ui-auth-layout", Ur);
// src/components/page-header/page-header.js
var Wr = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
      ::slotted(p) {
        margin: 0;
      }
    `];
	static properties = { _has: { state: !0 } };
	constructor() {
		super(), this._has = {
			breadcrumbs: !1,
			"": !1,
			meta: !1,
			actions: !1
		};
	}
	#e = (e) => {
		let t = e.target.assignedNodes({ flatten: !0 }).some((e) => e.nodeType === Node.ELEMENT_NODE || e.textContent.trim());
		this._has = {
			...this._has,
			[e.target.name]: t
		};
	};
	render() {
		return A`
      <div class="flex flex-col gap-3">
        <div part="breadcrumbs" ?hidden=${!this._has.breadcrumbs}>
          <slot name="breadcrumbs" @slotchange=${this.#e}></slot>
        </div>
        <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-4">
          <div class="flex min-w-0 max-w-3xl grow flex-col gap-2">
            <h1 part="heading" class="m-0 text-3xl font-semibold tracking-tight text-text text-balance sm:text-4xl">
              <slot name="heading"></slot>
            </h1>
            <div part="meta" class="flex flex-wrap items-center gap-3 text-sm text-muted" ?hidden=${!this._has.meta}>
              <slot name="meta" @slotchange=${this.#e}></slot>
            </div>
            <div part="description" class="text-base text-muted text-pretty" ?hidden=${!this._has[""]}>
              <slot @slotchange=${this.#e}></slot>
            </div>
          </div>
          <div part="actions" class="flex flex-wrap items-center gap-2" ?hidden=${!this._has.actions}>
            <slot name="actions" @slotchange=${this.#e}></slot>
          </div>
        </div>
      </div>
    `;
	}
};
customElements.get("ui-page-header") || customElements.define("ui-page-header", Wr);
// src/components/alert/alert.js
var Gr = {
	info: "border-info/30 bg-info/10 text-text",
	success: "border-success/30 bg-success/10 text-text",
	warning: "border-warning/30 bg-warning/10 text-text",
	danger: "border-danger/30 bg-danger/10 text-text"
}, Kr = {
	info: "text-info",
	success: "text-success",
	warning: "text-warning",
	danger: "text-danger"
}, qr = {
	info: j`<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>`,
	success: j`<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>`,
	warning: j`<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/>`,
	danger: j`<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6M9 9l6 6"/>`
}, Jr = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
      ::slotted(p) {
        margin: 0;
      }
    `];
	static properties = {
		tone: {
			type: String,
			reflect: !0
		},
		_has: { state: !0 }
	};
	#e = !1;
	constructor() {
		super(), this.tone = "info", this._has = {
			heading: !1,
			"": !1
		};
	}
	connectedCallback() {
		super.connectedCallback(), this.#e = !this.hasAttribute("role") || this.#e;
	}
	updated(e) {
		e.has("tone") && this.#e && this.setAttribute("role", this.tone === "danger" || this.tone === "warning" ? "alert" : "status");
	}
	#t = (e) => {
		let t = e.target.assignedNodes({ flatten: !0 }).some((e) => e.nodeType === Node.ELEMENT_NODE || e.textContent.trim());
		this._has = {
			...this._has,
			[e.target.name]: t
		};
	};
	render() {
		let e = Gr[this.tone] ? this.tone : "info";
		return A`
      <div part="alert" class="flex gap-3 rounded-ui border px-4 py-3 text-sm ${Gr[e]}" ?hidden=${!this._has.heading && !this._has[""]}>
        <span part="icon" class="mt-px shrink-0 ${Kr[e]}" aria-hidden="true">
          <slot name="icon">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${qr[e]}</svg>
          </slot>
        </span>
        <div class="flex min-w-0 flex-col gap-1">
          <div part="heading" class="font-semibold" ?hidden=${!this._has.heading}>
            <slot name="heading" @slotchange=${this.#t}></slot>
          </div>
          <div part="body"><slot @slotchange=${this.#t}></slot></div>
        </div>
      </div>
    `;
	}
};
customElements.get("ui-alert") || customElements.define("ui-alert", Jr);
// src/components/timeline/timeline.js
var Yr = {
	neutral: "bg-muted",
	primary: "bg-primary",
	success: "bg-success",
	warning: "bg-warning",
	danger: "bg-danger",
	info: "bg-info"
}, Xr = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
    `];
	static properties = { label: {
		type: String,
		reflect: !0
	} };
	constructor() {
		super(), this.label = "";
	}
	connectedCallback() {
		super.connectedCallback(), this.hasAttribute("role") || this.setAttribute("role", "list");
	}
	updated(e) {
		e.has("label") && (this.label ? this.setAttribute("aria-label", this.label) : this.removeAttribute("aria-label"));
	}
	render() {
		return A`<div class="flex flex-col"><slot></slot></div>`;
	}
}, Zr = class extends I {
	static styles = [...I.styles, o`
      :host {
        display: block;
      }
      :host(:last-of-type) [part='line'] {
        display: none;
      }
      :host(:last-of-type) [part='content'] {
        padding-bottom: 0;
      }
      ::slotted(p) {
        margin: 0;
      }
    `];
	static properties = {
		tone: {
			type: String,
			reflect: !0
		},
		_hasBody: { state: !0 }
	};
	constructor() {
		super(), this.tone = "neutral", this._hasBody = !1;
	}
	connectedCallback() {
		super.connectedCallback(), this.hasAttribute("role") || this.setAttribute("role", "listitem");
	}
	#e = (e) => {
		this._hasBody = e.target.assignedNodes({ flatten: !0 }).some((e) => e.nodeType === Node.ELEMENT_NODE || e.textContent.trim());
	};
	render() {
		return A`
      <div class="relative flex gap-3">
        <div class="relative flex w-3 shrink-0 justify-center" aria-hidden="true">
          <span part="dot" class="relative z-10 mt-1.5 size-2.5 rounded-full ring-4 ring-surface ${Yr[this.tone] ?? Yr.neutral}"></span>
          <span part="line" class="absolute top-4 -bottom-1.5 w-px bg-border"></span>
        </div>
        <div part="content" class="flex min-w-0 flex-1 flex-col gap-1 pb-5 text-sm">
          <div part="heading" class="flex flex-wrap items-center gap-x-2 gap-y-1">
            <span class="font-semibold text-text"><slot name="heading"></slot></span>
            <span class="text-xs text-muted"><slot name="meta"></slot></span>
          </div>
          <div part="body" class="text-text" ?hidden=${!this._hasBody}><slot @slotchange=${this.#e}></slot></div>
        </div>
      </div>
    `;
	}
};
customElements.get("ui-timeline") || customElements.define("ui-timeline", Xr), customElements.get("ui-timeline-item") || customElements.define("ui-timeline-item", Zr);
export { Kn as COUNTRIES, I as TwElement, Jr as UiAlert, Ur as UiAuthLayout, Wt as UiAvatar, ar as UiAvatarGroup, rr as UiBadge, bt as UiBarChart, en as UiBreadcrumbItem, $t as UiBreadcrumbs, Fe as UiButton, mn as UiCalendar, qe as UiCard, An as UiChart, Sn as UiCheckbox, zn as UiCombobox, or as UiDataGrid, sr as UiDataGridItem, Gn as UiDatePicker, Rr as UiDivider, ft as UiDonut, $n as UiDropzone, wt as UiErrorPage, Zn as UiFileItem, Ar as UiFooter, jn as UiFunnel, Nr as UiGrid, Fr as UiGridItem, It as UiInput, an as UiListItem, Re as UiMenu, ze as UiMenuItem, xn as UiModal, Xt as UiNavGroup, Qt as UiNavItem, Or as UiNavbar, kr as UiNavbarLink, Wr as UiPageHeader, fr as UiPagination, Hr as UiPasswordStrength, Jn as UiPhoneInput, Ln as UiPolarChart, ct as UiProgress, dt as UiProgressRing, Pn as UiRadialBars, En as UiRadio, wn as UiRadioGroup, mt as UiSegmentBar, Lt as UiSelect, Tr as UiSidebar, yt as UiSparkline, Ve as UiSplitButton, Cr as UiSpreadsheet, nt as UiStat, Lr as UiStep, Ir as UiSteps, zt as UiSwitch, qt as UiTab, Jt as UiTabPanel, gr as UiTable, Kt as UiTabs, Xr as UiTimeline, Zr as UiTimelineItem, Qe as UiTrend, Br as passwordRules };
