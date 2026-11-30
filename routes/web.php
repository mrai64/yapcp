<?php

/**
 * web.php
 * livewire 4 Volt SFC with few exceptions
 *
 * Here are listed url with blade with middleware with name assigned at route
 * so when coded route('credits.notice') platform expose /credits
 * as relative url.
 *
 * Routes cannot be sorted. The seven action repeated schema is
 * 1. index           (listed)
 * 2. create + store  (add)
 * 3. show            (listed)
 * 4. edit + update   (modify)
 * 5. delete          (remove)
 *
 * Previous version of route list is on ./web_stash.bak
 * !
 * ! Check App\Providers\AppServiceProvider for model-submodel
 * !
 */

use App\Models\ContestPatronage;
use App\Models\Federation as ModelsFederation;
use App\Models\FederationSection as ModelsFederationSection;
use App\Models\FederationMore as ModelsFederationMore;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

// 1. Guest welcome and credits
Route::view('/', 'welcome')
    ->middleware(['throttle:welcome-page']) // rate limit
    ->name('welcome.aboard');
Route::view('/credits', 'credits')
    ->middleware(['throttle:welcome-page'])
    ->name('credits.notice');
// docs - thru login access

/**
 * User
 */
// login - jeststream job
// register - jetstream job
Volt::route('/user/dashboard', 'user.dashboard')
    ->middleware(['auth', 'verified'])
    ->name('user.dashboard');
// user add her/himself to organization see organization.user.add
// user create new her/him organization see organization.add
// applied contest list @livewire user.contest.applied
// ended contest list @livewire user.contest.closed
// juror contest list @livewire user.contest.juror

/**
 * UserContact
 */
// UserContact Add build with user registration
Volt::route('/user/contact/show', 'user.contact.show')
    ->middleware(['auth', 'verified'])
    ->name('user.contact.show');
// userContact id
Volt::route('/user/contact/modify1/{user_contact}', 'user.contact.modify1')
    ->middleware(['auth', 'verified'])
    ->name('user.contact.modify1');
// userContact postal address
Volt::route('/user/contact/modify2/{user_contact}', 'user.contact.modify2')
    ->middleware(['auth', 'verified'])
    ->name('user.contact.modify2');
// userContact cellular
Volt::route('/user/contact/modify3/{user_contact}', 'user.contact.modify3')
    ->middleware(['auth', 'verified'])
    ->name('user.contact.modify3');
// userContact social
Volt::route('/user/contact/modify4/{user_contact}', 'user.contact.modify4')
    ->middleware(['auth', 'verified'])
    ->name('user.contact.modify4');
// userContact federation_more
Volt::route('/user/contact/modify5/{user_contact}', 'user.contact.modify5')
    ->middleware(['auth', 'verified'])
    ->name('user.contact.modify5');
// user.contact.remove
//   userContact remove no - remove is a job after n month of inactivity
//   and require also removing user works after backup
// see admin.user-contact.listed userContact paginated list - for admin

/**
 * UserWork
 */
// aka user.gallery.add
Volt::route('/user/work/add', 'user.work.add')
    ->middleware(['auth', 'verified'])
    ->name('user.work.add');
Volt::route('/user/work/listed1', 'user.work.listed1')
    ->middleware(['auth', 'verified'])
    ->name('user.work.listed1');
Volt::route('/user/work/listed2', 'user.work.listed2')
    ->middleware(['auth', 'verified'])
    ->name('user.work.listed2');
Volt::route('/user/work/modify/{user_work}', 'user.work.modify')
    ->middleware(['auth', 'verified'])
    ->name('user.work.modify');
Volt::route('/user/work/remove/{user_work}', 'user.work.remove')
    ->middleware(['auth', 'verified'])
    ->name('user.work.remove');

/**
 * UserWorkMore
 */
// TODO user.workmore.add
// TODO user.workmore.listed no
// TODO user.workmore.modify
// TODO user.workmore.remove

/**
 * Organization
 */
Volt::route('/organization/listed', 'organization.listed')
    ->middleware(['auth', 'verified'])
    ->name('organization.listed');
Volt::route('/organization/add', 'organization.add')
    ->middleware(['auth', 'verified'])
    ->name('organization.add');
Volt::route('/organization/dashboard/{organization}', 'organization.dashboard')
    ->middleware(['auth', 'verified', 'can:view,organization'])
    ->name('organization.dashboard');
Volt::route('/organization/modify/{organization}', 'organization.modify')
    ->middleware(['auth', 'verified', 'can:update,organization'])
    ->name('organization.modify');
Volt::route('/organization/remove/{organization}', 'organization.remove')
    ->middleware(['auth', 'verified', 'can:delete,organization'])
    ->name('organization.remove');
// TODO
Volt::route('/organization/user/listed/{organization}', 'organization.user.listed')
    ->middleware(['auth', 'verified'])
    ->name('organization.user.listed');
Volt::route('/organization/user/add/{organization}', 'organization.user.add')
    ->middleware(['auth', 'verified'])
    ->name('organization.user.add');
// ? TODO
Volt::route('/organization/contest/listed/{organization}', 'organization.contest.listed')
    ->middleware(['auth', 'verified'])
    ->name('organization.contest.listed');

// Contest design
Volt::route('/organization/design/contest/detail/{contest}', 'organization.design.contest.detail')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.contest.detail');
Volt::route('/organization/design/contest/make/{organization}', 'organization.design.contest.make')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.contest.make');
Volt::route('/organization/design/contest/modify-name/{contest}', 'organization.design.contest.modify-name')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.contest.modify-name');
Volt::route('/organization/design/contest/modify-calendar/{contest}', 'organization.design.contest.modify-calendar')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.contest.modify-calendar');
Volt::route('/organization/design/contest/modify-url/{contest}', 'organization.design.contest.modify-url')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.contest.modify-url');
Volt::route('/organization/design/circuit/make/{organization}', 'organization.design.circuit.make')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.circuit.make');
Volt::route('/organization/design/circuit/modify-name/{contest}', 'organization.design.circuit.modify-name')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.circuit.modify-name');
Volt::route('/organization/design/circuit/modify-calendar/{contest}', 'organization.design.circuit.modify-calendar')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.circuit.modify-calendar');
Volt::route('/organization/design/circuit/modify-url/{contest}', 'organization.design.circuit.modify-url')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.circuit.modify-url');

// ContestPatronage design
Volt::route('/organization/design/contest-patronage/listed/{contest}', 'organization.design.contest-patronage.listed')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.contest-patronage.listed');
Volt::route('/organization/design/contest-patronage/add/{contest}', 'organization.design.contest-patronage.add')
    ->middleware(['auth', 'verified']) // authorize in mount()
    ->name('organization.design.contest-patronage.add');
Volt::route('/organization/design/contest-patronage/modify/{contest_patronage}', 'organization.design.contest-patronage.modify')
    ->middleware(['auth', 'verified']) // authorize in mount() was: ", 'can:modify,contest_patronage,contest'])"
    ->name('organization.design.contest-patronage.modify');
Volt::route('/organization/design/contest-patronage/remove/{contest_patronage}', 'organization.design.contest-patronage.remove')
    ->middleware(['auth', 'verified']) // , 'can:delete,contest-patronage,contest'])
    ->name('organization.design.contest-patronage.remove');
// ContestPatronage for Circuit
Volt::route('/organization/design/circuit-patronage/listed/{contest}', 'organization.design.circuit-patronage.listed')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.circuit-patronage.listed');
Volt::route('/organization/design/circuit-patronage/add/{contest}', 'organization.design.circuit-patronage.add')
    ->middleware(['auth', 'verified']) // authorize in mount()
    ->name('organization.design.circuit-patronage.add');
Volt::route('/organization/design/circuit-patronage/modify/{contest_patronage}', 'organization.design.circuit-patronage.modify')
    ->middleware(['auth', 'verified']) // authorize in mount() was: ", 'can:modify,contest_patronage,contest'])"
    ->name('organization.design.circuit-patronage.modify');
Volt::route('/organization/design/circuit-patronage/remove/{contest_patronage}', 'organization.design.circuit-patronage.remove')
    ->middleware(['auth', 'verified']) // , 'can:delete,contest_patronage,contest'])
    ->name('organization.design.circuit-patronage.remove');

// ContestSection design
Volt::route('/organization/design/contest-section/listed/{contest}', 'organization.design.contest-section.listed')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.contest-section.listed');
Volt::route('/organization/design/contest-section/add/{contest}', 'organization.design.contest-section.add')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.contest-section.add');
Volt::route(
    '/organization/design/contest-section/modify/{contest_section}',
    'organization.design.contest-section.modify'
)
    ->middleware(['auth', 'verified'])
    ->name('organization.design.contest-section.modify');
Volt::route(
    '/organization/design/contest-section/remove/{contest_section}',
    'organization.design.contest-section.remove'
)
    ->middleware(['auth', 'verified'])
    ->name('organization.design.contest-section.remove');
// ContestSection for Circuit
Volt::route('/organization/design/circuit-section/listed/{contest}', 'organization.design.circuit-section.listed')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.circuit-section.listed');
Volt::route('/organization/design/circuit-section/add/{contest}', 'organization.design.circuit-section.add')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.circuit-section.add');
Volt::route('/organization/design/circuit-section/modify/{contest_section}', 'organization.design.circuit-section.modify')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.circuit-section.modify');
Volt::route('/organization/design/circuit-section/remove/{contest_section}', 'organization.design.circuit-section.remove')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.circuit-section.remove');

// ContestJury design
Volt::route('/organization/design/contest-jury/listed/{contest}', 'organization.design.contest-jury.listed')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.contest-jury.listed');
Volt::route('/organization/design/contest-jury/add1/{contest_section}', 'organization.design.contest-jury.add1')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.contest-jury.add1');
Volt::route('/organization/design/contest-jury/add2/{contest_section}', 'organization.design.contest-jury.add2')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.contest-jury.add2');
Volt::route('/organization/design/contest-jury/add3/{contest_section}', 'organization.design.contest-jury.add3')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.contest-jury.add3');
Volt::route('/organization/design/contest-jury/modify/{contest_jury}', 'organization.design.contest-jury.modify')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.contest-jury.modify');
Volt::route('/organization/design/contest-jury/remove/{contest_jury}', 'organization.design.contest-jury.remove')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.contest-jury.remove');
// ContestJury design for Circuit
Volt::route('/organization/design/circuit-jury/listed/{contest}', 'organization.design.circuit-jury.listed')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.circuit-jury.listed');
// contest_section parm is facultative
Volt::route('/organization/design/circuit-jury/add1/{contest}/{contest_section?}', 'organization.design.circuit-jury.add1')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.circuit-jury.add1');
Volt::route('/organization/design/circuit-jury/add2/{contest}/{contest_section?}', 'organization.design.circuit-jury.add2')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.circuit-jury.add2');
Volt::route('/organization/design/circuit-jury/add3/{contest}/{contest_section?}', 'organization.design.circuit-jury.add3')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.circuit-jury.add3');
Volt::route('/organization/design/circuit-jury/modify/{contest_jury}', 'organization.design.circuit-jury.modify')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.circuit-jury.modify');
Volt::route('/organization/design/circuit-jury/remove/{contest_jury}', 'organization.design.circuit-jury.remove')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.circuit-jury.remove');

// ContestAwards design
Volt::route('/organization/design/contest-award/listed/{contest}', 'organization.design.contest-award.listed')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.contest-award.listed');
// Note: use of ? is for facultative value,
//   when contest_section is missing, prize is for contest
Volt::route('/organization/design/contest-award/add/{contest}/{contest_section?}', 'organization.design.contest-award.add')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.contest-award.add');
Volt::route('/organization/design/contest-award/modify/{contest_award}', 'organization.design.contest-award.modify')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.contest-award.modify');
Volt::route('/organization/design/contest-award/remove/{contest_award}', 'organization.design.contest-award.remove')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.contest-award.remove');
// ContestAwards design for Circuit
Volt::route('/organization/design/circuit-award/listed/{contest}', 'organization.design.circuit-award.listed')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.circuit-award.listed');
// At now, no section for circuit awards, but theoretically admissible
Volt::route('/organization/design/contest-award/add/{contest}', 'organization.design.circuit-award.add')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.circuit-award.add');
Volt::route('/organization/design/circuit-award/modify/{contest_award}', 'organization.design.circuit-award.modify')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.circuit-award.modify');
Volt::route('/organization/design/circuit-award/remove/{contest_award}', 'organization.design.circuit-award.remove')
    ->middleware(['auth', 'verified'])
    ->name('organization.design.circuit-award.remove');

// ContestParticipant manage
// list of contest participants for manage fee_payment
Volt::route('/organization/contest-participant/listed/{contest}', 'organization.contest-participant.listed')
    ->middleware(['auth', 'verified'])
    ->name('organization.contest-participant.listed');

// ContestWork manage
// list of contest works to be reviewed
Volt::route('/organization/contest-work/listed/{contest}', 'organization.contest-work.listed')
    ->middleware(['auth', 'verified'])
    ->name('organization.contest-work.listed');
// single work review
Volt::route('/organization/contest-work/review/{contestWork}', 'organization.contest-work.review')
    ->middleware(['auth', 'verified'])
    ->name('organization.contest-work.review');
// single work review: OK
Volt::route('/organization/user-work-validation/validate/{contestWork}', 'organization.user-work-validation.validate')
    ->middleware(['auth', 'verified'])
    ->name('organization.user-work-validation.validate');

// ContesWaiting manage
// ask locked because - exclude ContestWork from participate
Volt::route('/organization/contest-waiting/notify/{contestWork}', 'organization.contest-waiting.notify')
    ->middleware(['auth', 'verified'])
    ->name('organization.contest-waiting.notify');
// Resolve contestWaiting issue, list of - contestWork return valid for participate
Volt::route('/organization/contest-waiting/resolve/{contest}', 'organization.contest-waiting.resolve')
    ->middleware(['auth', 'verified'])
    ->name('organization.contest-waiting.resolve');
// ask resolve - ContestWork associated
Volt::route('/organization/contest-waiting/solved-because/{contestWaiting}', 'organization.contest-waiting.resolved-because')
    ->middleware(['auth', 'verified'])
    ->name('organization.contest-waiting.resolved-because');

// Contest Jury manage
Volt::route('/organization/contest-jury/juror-board/{contest}', 'organization.contest-jury.juror-board')
    ->middleware(['auth', 'verified'])
    ->name('organization.contest-jury.juror-board');
Volt::route('/organization/contest-vote/section-scoreboard/{contestSection}', 'organization.contest-vote.section-scoreboard')
    ->middleware(['auth', 'verified'])
    ->name('organization.contest-vote.section-scoreboard');
// contestSection: missing parm is 'for contest'
Volt::route('/organization/contest-award/listed/{contest}/{contestSection?}', 'organization.contest-award.listed')
    ->middleware(['auth', 'verified'])
    ->name('organization.contest-award.listed');
Volt::route('/organization/contest-award/candidate/{contestSection}', 'organization.contest-award.candidate')
    ->middleware(['auth', 'verified'])
    ->name('organization.contest-award.candidate');
Volt::route('/organization/contest-award/contest/{contest}', 'organization.contest-award.contest')
    ->middleware(['auth', 'verified'])
    ->name('organization.contest-award.contest');
Volt::route('/organization/contest-award/citation/{contestAward}', 'organization.contest-award.citation')
    ->middleware(['auth', 'verified'])
    ->name('organization.contest-award.citation');
Volt::route('/organization/contest-award/minute-draft/{contest}', 'organization.contest-award.minute')
    ->middleware(['auth', 'verified'])
    ->name('organization.contest-award.minute');

// Contest Docs manage
Volt::route('/organization/docs/listed/{contest}', 'organization.docs.listed')
    ->middleware(['auth', 'verified'])
    ->name('organization.docs.listed');
Volt::route('/organization/docs/add/{contest}', 'organization.docs.add')
    ->middleware(['auth', 'verified'])
    ->name('organization.docs.add');

/**
 * Federation
 */
// for all registered user
Volt::route('/federation/listed', 'federation.listed')
    ->middleware(['auth', 'verified'])
    ->name('federation.listed');
// for admin group
Volt::route('/federation/add', 'federation.add')
    ->middleware(['auth', 'verified', 'can:create,' . ModelsFederation::class])
    ->name('federation.add');
Volt::route('/federation/modify/{federation}', 'federation.modify')
    ->middleware(['auth', 'verified', 'can:update,federation'])
    ->name('federation.modify');
Volt::route('/federation/remove/{federation}', 'federation.remove')
    ->middleware(['auth', 'verified', 'can:delete,federation'])
    ->name('federation.remove');

/**
 * Federation Section n themes
 * for admin
 */
// for all registered user
Volt::route('/federation-section/listed/{federation}', 'federation-section.listed')
    ->middleware(['auth', 'verified'])
    ->name('federation-section.listed');
// for admin group
Volt::route('/federation-section/add/{federation}', 'federation-section.add')
    ->middleware(['auth', 'verified', 'can:create,' . ModelsFederationSection::class])
    ->name('federation-section.add');
Volt::route('/federation-section/modify/{federation_section}', 'federation-section.modify')
    ->middleware(['auth', 'verified', 'can:update,' . ModelsFederationSection::class])
    ->name('federation-section.modify');
Volt::route('/federation-section/remove/{federation_section}', 'federation-section.remove')
    ->middleware(['auth', 'verified', 'can:delete,' . ModelsFederationSection::class])
    ->name('federation-section.delete');

/**
 * Federation More fields
 */
// for all registered user
Volt::route('/federation-more/listed/{federation}', 'federation-more.listed')
    ->middleware(['auth', 'verified'])
    ->name('federation-more.listed');
// for admin group
Volt::route('/federation-more/add/{federation}', 'federation-more.add')
    ->middleware(['auth', 'verified', 'can:create,' . ModelsFederationMore::class])
    ->name('federation-more.add');
Volt::route('/federation-more/modify/{federation_more}', 'federation-more.modify')
    ->middleware(['auth', 'verified', 'can:update,federation_more'])
    ->name('federation-more.modify');
Volt::route('/federation-more/remove/{federation_more}', 'federation-more.remove')
    ->middleware(['auth', 'verified', 'can:delete,federation_more'])
    ->name('federation-more.remove');

/**
 * User Contest
 */
// to build contest - see /organization/design upper
// open contest for participate
Volt::route('/user/contest/open-listed', 'user.contest.listed-open')
    ->middleware(['auth', 'verified'])
    ->name('user.contest.listed-open');
Volt::route('/user/contest/participate/{contest}', 'user.contest.participate')
    ->middleware(['auth', 'verified'])
    ->name('user.contest.participate');
Volt::route('/user/contest/participate/remove/{contestWork}', 'user.contest-work.remove')
    ->middleware(['auth', 'verified'])
    ->name('user.contest-work.remove');
// closed contest board - facultative contestYear format yyyy
Volt::route('/user/contest/closed-listed/{contestYear?}', 'user.contest.listed-closed')
    ->middleware(['auth', 'verified'])
    ->name('user.contest.listed-closed');
Volt::route('/user/contest/participate/group-member/{contest}', 'user.contest.group-member')
    ->middleware(['auth', 'verified'])
    ->name('user.contest.group-member');

// contest-participant for open contest
Volt::route('/user/contest-participant/open/{contest}', 'user.contest-participant.listed-open')
    ->middleware(['auth', 'verified'])
    ->name('user.contest-participant.listed-open');
// contest-participant for closed contest - paginated
Volt::route('/user/contest/who-participated/{contest}', 'user.contest.who-participated')
    ->middleware(['auth', 'verified'])
    ->name('user.contest.who-participated');
// contest-participant for closed contest - full page
Volt::route('/user/contest/participant-board/{contest}', 'user.contest.participant-board')
    ->middleware(['auth', 'verified'])
    ->name('user.contest.participant-board');

/**
 * Juror all
 *
 */
Volt::route('/juror/contest/dashboard/{contest}', 'juror.contest.dashboard')
    ->middleware(['auth', 'verified'])
    ->name('juror.contest.dashboard');
// vote in a section a work a time
Volt::route('/juror/contest/section-vote/{contestSection}', 'juror.contest.section')
    ->middleware(['auth', 'verified'])
    ->name('juror.contest.section');
// vote board to modify
Volt::route('/juror/contest/voted-board/{contestSection}', 'juror.contest.voted-board')
    ->middleware(['auth', 'verified'])
    ->name('juror.contest.voted-board');
// modify previous vote
Volt::route('/juror/contest/modify/{contestVote}', 'juror.contest.modify-vote')
    ->middleware(['auth', 'verified'])
    ->name('juror.contest.modify-vote');
// vote in a section a work a time
Volt::route('/juror/contest/in-out/{contestSection}', 'juror.contest.in-out-vote')
    ->middleware(['auth', 'verified'])
    ->name('juror.contest.in-out-vote');

/**
 * Admin all about
 *
 */
Volt::route('/admin/dashboard', 'admin.dashboard')
    ->middleware(['auth', 'verified', 'can:access-admin'])
    ->name('admin.dashboard');
Volt::route('/admin/country/listed', 'admin.country.listed')
    ->middleware(['auth', 'verified', 'can:access-admin'])
    ->name('admin.country.listed');
Volt::route('/admin/federation-more/listed', 'admin.federation-more.listed')
    ->middleware(['auth', 'verified', 'can:access-admin'])
    ->name('admin.federation-more.listed');
Volt::route('/admin/timezone/listed', 'admin.timezone.listed')
    ->middleware(['auth', 'verified', 'can:access-admin'])
    ->name('admin.timezone.listed');
Volt::route('/admin/user-contact/listed', 'admin.user-contact.listed')
    ->middleware(['auth', 'verified', 'can:access-admin'])
    ->name('admin.user-contact.listed');
// TODO
Volt::route('/admin/user-contact/add', 'admin.user-contact.add')
    ->middleware(['auth', 'verified', 'can:access-admin'])
    ->name('admin.user-contact.add');
// Backups
Volt::route('/admin/backup/contest/1st', 'admin.backup.contest1st')
    ->middleware(['auth', 'verified', 'can:access-admin'])
    ->name('admin.backup.contest1st');
Volt::route('/admin/backup/contest/2nd', 'admin.backup.contest2nd')
    ->middleware(['auth', 'verified', 'can:access-admin'])
    ->name('admin.backup.contest2nd');
Volt::route('/admin/backup/user', 'admin.backup.user')
    ->middleware(['auth', 'verified', 'can:access-admin'])
    ->name('admin.backup.user');
Volt::route('/admin/backup/user-work/{backingUpUser}', 'admin.backup.user-work')
    ->middleware(['auth', 'verified', 'can:access-admin'])
    ->name('admin.backup.user-work');
// Imports
Volt::route('/admin/import/contest/1st', 'admin.import.contest1st')
    ->middleware(['auth', 'verified', 'can:access-admin'])
    ->name('admin.import.contest1st');
Volt::route('/admin/import/user', 'admin.import.user')
    ->middleware(['auth', 'verified', 'can:access-admin'])
    ->name('admin.import.user');
Volt::route('/admin/import/user-edited', 'admin.import.user-edited')
    ->middleware(['auth', 'verified', 'can:access-admin'])
    ->name('admin.import.user-edited');

/**
 * end of list
 */
