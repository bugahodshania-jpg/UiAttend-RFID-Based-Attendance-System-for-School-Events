const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

function setup(withSchool = false) {
  const nodes = {};
  const ids = ['edit-userid-display', 'edit-role-display', 'edit-username-display', 'edit-email',
    'edit-first-name', 'edit-middle-name', 'edit-last-name', 'edit-extension-name',
    'edit-dob', 'edit-sex', 'edit-street', 'edit-barangay', 'edit-city', 'edit-province', 'edit-zip'];
  if (withSchool) ids.push('edit-college', 'edit-program', 'edit-year-level');
  ids.forEach(id => {
    nodes[id] = {
      id, value: '', style: {}, options: [],
      closest: () => ({ appendChild(node) { nodes[node.id] = node; } }),
      setAttribute() {}, removeAttribute() {}, addEventListener() {},
      focus() { nodes.focused = id; }
    };
  });
  nodes['edit-form'] = { querySelector: () => null };
  let ready;
  const document = {
    getElementById: id => nodes[id] || null,
    createElement: () => ({ setAttribute() {}, remove() { delete nodes[this.id]; } }),
    addEventListener(event, callback) { if (event === 'DOMContentLoaded') ready = callback; }
  };
  const window = {};
  vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../javascript/shared/user_edit_validation.js'), 'utf8'), { document, window, Date });
  ready();
  return { nodes, window };
}

const admin = setup();
admin.nodes['edit-username-display'].value = 'legacy-name';
admin.window.captureEditInformationValues();
assert.equal(admin.window.validateEditInformation(), true, 'unchanged legacy values should not block an edit');

admin.nodes['edit-username-display'].value = 'Bad Name';
assert.equal(admin.window.validateEditInformation(), false);
assert.equal(admin.nodes.focused, 'edit-username-display');
admin.nodes['edit-username-display'].value = 'ana_cruz';
admin.nodes['edit-zip'].value = '123';
assert.equal(admin.window.validateEditInformation(), false, 'changed ZIP needs four digits');
admin.nodes['edit-zip'].value = '1234';
admin.nodes['edit-dob'].value = '2020-01-01';
assert.equal(admin.window.validateEditInformation(), false, 'changed birthdate must meet age rule');
admin.nodes['edit-dob'].value = '1990-01-01';
assert.equal(admin.window.validateEditInformation(), true);
const today = new Date();
const cutoff = new Date(today.getFullYear() - 18, today.getMonth(), today.getDate());
const format = date => date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(date.getDate()).padStart(2, '0');
assert.equal(admin.nodes['edit-dob'].max, format(cutoff), 'date picker should stop at the 18th birthday');
admin.nodes['edit-dob'].value = format(new Date(cutoff.getFullYear(), cutoff.getMonth(), cutoff.getDate() + 1));
assert.equal(admin.window.validateEditInformation(), false, 'one day short of 18 must be rejected');
admin.nodes['edit-dob'].value = format(cutoff);
assert.equal(admin.window.validateEditInformation(), true, 'exactly 18 years old is allowed');

const superAdmin = setup(true);
superAdmin.nodes['edit-role-display'].value = 'Admin';
superAdmin.window.captureEditInformationValues();
superAdmin.nodes['edit-role-display'].value = 'User';
assert.equal(superAdmin.window.validateEditInformation(), false, 'changing to student requires school fields');

console.log('Edit Information validation checks passed.');
