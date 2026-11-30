const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const script = fs.readFileSync(path.join(__dirname, '..', 'javascript', 'shared', 'public_registration_draft.js'), 'utf8');
const saved = new Map();
const storage = {
  getItem: key => saved.get(key) ?? null,
  setItem: (key, value) => saved.set(key, value),
  removeItem: key => saved.delete(key)
};

function form(names, username = '') {
  const fields = Object.fromEntries(names.map(name => [name, { value: '', dispatchEvent() {} }]));
  return {
    listeners: {},
    fields,
    elements: { namedItem: name => fields[name] ?? null },
    getAttribute: name => name === 'data-registration-username' ? username : null,
    addEventListener(name, callback) { this.listeners[name] = callback; }
  };
}

function visit(pathname, activeForm, search = '') {
  const window = { listeners: {}, addEventListener(name, callback) { this.listeners[name] = callback; } };
  const location = { pathname, search, reloads: 0, reload() { this.reloads++; } };
  window.location = location;
  const document = {
    listeners: {},
    getElementById: id => id === 'registerForm' && pathname === '/register.php' ? activeForm
      : id === 'sqForm' && pathname === '/registration_security_questions.php' ? activeForm : null,
    addEventListener(name, callback) { this.listeners[name] = callback; }
  };
  window.document = document;
  vm.runInNewContext(script, {
    window, document, sessionStorage: storage, location,
    URLSearchParams, Event: class {}, calculateAge() {}
  });
  return window;
}

const first = form(['fname', 'street', 'uname', 'pass', 'repass']);
let page = visit('/register.php', first);
first.fields.fname.value = 'Ada';
first.fields.street.value = 'Main';
first.fields.uname.value = 'ada_lovelace';
first.fields.pass.value = 'Secret123!';
first.fields.repass.value = 'Secret123!';
page.uiattendRegistrationSetDraftStep(2);
const reloaded = form(['fname', 'street', 'uname', 'pass', 'repass']);
page = visit('/register.php', reloaded);
assert.equal(page.uiattendRegistrationDraftStep, 2);
assert.equal(reloaded.fields.fname.value, 'Ada');
assert.equal(reloaded.fields.street.value, 'Main');
assert.equal(reloaded.fields.pass.value, 'Secret123!');
page.document.listeners.click({ target: { closest: () => ({}) } });
page.listeners.pagehide();
assert.equal(saved.size, 0, 'Leaving registration kept its draft.');
page.listeners.pageshow({ persisted: true });
assert.equal(page.location.reloads, 1, 'Returning to an exited form kept a cached page.');
const afterExit = form(['fname', 'street', 'uname', 'pass', 'repass']);
assert.equal(visit('/register.php', afterExit).uiattendRegistrationDraftStep, 1);
assert.equal(afterExit.fields.fname.value, '');

const questions = form(['q1', 'a1', 'q2', 'a2', 'q3', 'a3'], 'ada_lovelace');
visit('/registration_security_questions.php', questions);
questions.fields.q1.value = 'First question';
questions.fields.a1.value = 'First answer';
questions.listeners.input();
const questionsReloaded = form(['q1', 'a1', 'q2', 'a2', 'q3', 'a3'], 'ada_lovelace');
const securityPage = visit('/registration_security_questions.php', questionsReloaded);
assert.equal(questionsReloaded.fields.q1.value, 'First question');
assert.equal(questionsReloaded.fields.a1.value, 'First answer');
securityPage.document.listeners.click({ target: { closest: () => ({}) } });
securityPage.listeners.pagehide();
assert.equal(saved.size, 0, 'Leaving security questions kept its draft.');

const final = form(['fname', 'street', 'uname', 'pass', 'repass']);
page = visit('/register.php', final);
final.fields.fname.value = 'Grace';
final.listeners.input();
visit('/login.php', null, '?registered=success');
assert.equal(saved.size, 0);
page.uiattendRegistrationClearDraft();
page.listeners.pagehide();
assert.equal(saved.size, 0);
console.log('Public registration draft checks passed.');
