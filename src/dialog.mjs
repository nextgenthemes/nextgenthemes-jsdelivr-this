const d = document;
const qs = d.querySelector.bind( d );
const qsa = d.querySelectorAll.bind( d );
const adminBarLink = qs( '#wp-admin-bar-ngt-jsdelivr a' );
const styles = qsa( 'link[href^="https://cdn.jsdelivr.net"]' );
const scripts = qsa( 'script[src^="https://cdn.jsdelivr.net"]' );

/** @type {HTMLDialogElement | null} */
const _dialog = qs( '.ngt-jsdelivr-dialog' );

const dialogP = qs( '.ngt-jsdelivr-dialog p' );

/** @type {HTMLPreElement | null} */
const _dialogPre = qs( '.ngt-jsdelivr-dialog pre' );

const dialogClose = qs( '.ngt-jsdelivr-dialog button' );

if ( ! adminBarLink || ! _dialog || ! dialogClose || ! _dialogPre ) {
	// Top-level `return` is valid in an ES module but TypeScript's parser
	// rejects it in checked .mjs files (TS1108). Self-checking suppression:
	// if TS ever supports it, this flags as unused and can be removed.
	// @ts-expect-error
	return;
}

// Re-bind the narrowed, non-null refs so the types carry into the closures
// below (TS control-flow narrowing does not propagate into `function`
// declarations or event callbacks).
/** @type {HTMLDialogElement} */
const dialog = _dialog;
/** @type {HTMLPreElement} */
const dialogPre = _dialogPre;

/**
 * @param {string} url
 */
function appendURL( url ) {
	const newText = d.createTextNode( url.replace( 'https://', '' ) + '\n' );
	dialogPre.appendChild( newText );
}

function appendImportMapURLs() {
	const importMapElement = d.getElementById( 'wp-importmap' );
	if ( ! importMapElement ) {
		return;
	}
	let importMap;
	try {
		importMap = JSON.parse( importMapElement.textContent );
	} catch ( error ) {
		console.error( 'Failed to parse import map:', error );
		return;
	}
	const integrity = importMap.integrity || {};

	for ( const url in integrity ) {
		if ( Object.hasOwnProperty.call( integrity, url ) ) {
			if ( url.startsWith( 'https://cdn.jsdelivr.net' ) ) {
				continue;
			}

			appendURL( url );
		}
	}
}

appendImportMapURLs();

scripts.forEach( ( el ) => {
	const src = el.getAttribute( 'src' );
	if ( src ) {
		appendURL( src );
	}
} );

styles.forEach( ( el ) => {
	const href = el.getAttribute( 'href' );
	if ( href ) {
		appendURL( href );
	}
} );

adminBarLink.removeAttribute( 'href' );
adminBarLink.setAttribute( 'type', 'button' );
adminBarLink.addEventListener( 'click', () => {
	dialog.showModal();
} );
dialogClose.addEventListener( 'click', () => {
	dialog.close();
} );
