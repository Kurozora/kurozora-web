<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static StaffActionKind GrantRole()
 * @method static StaffActionKind RemoveRole()
 * @method static StaffActionKind SuspendRoles()
 * @method static StaffActionKind ReinstateRoles()
 * @method static StaffActionKind DeleteFeedMessage()
 * @method static StaffActionKind DeleteRating()
 * @method static StaffActionKind DeleteParentalGuideEntry()
 * @method static StaffActionKind MarkCommunityPick()
 * @method static StaffActionKind RemoveCommunityPick()
 * @method static StaffActionKind IssueTimeout()
 * @method static StaffActionKind RevokeTimeout()
 * @method static StaffActionKind AcceptSuggestion()
 * @method static StaffActionKind DismissSuggestion()
 * @method static StaffActionKind RevertChange()
 * @method static StaffActionKind LockField()
 * @method static StaffActionKind ReleaseLock()
 * @method static StaffActionKind ApproveChange()
 * @method static StaffActionKind RejectChange()
 * @method static StaffActionKind ResetContributorTier()
 * @method static StaffActionKind RollbackUser()
 * @method static StaffActionKind FreezeUser()
 * @method static StaffActionKind ScheduleDelete()
 * @method static StaffActionKind CancelDelete()
 * @method static StaffActionKind DeleteTitle()
 * @method static StaffActionKind RestoreTitle()
 * @method static StaffActionKind ScheduleMerge()
 * @method static StaffActionKind CancelMerge()
 * @method static StaffActionKind MergeTitle()
 * @method static StaffActionKind UndoMerge()
 * @method static StaffActionKind ImportLyrics()
 * @method static StaffActionKind ShowLyrics()
 * @method static StaffActionKind HideLyrics()
 * @method static StaffActionKind DeleteLyrics()
 * @method static StaffActionKind DismissReport()
 * @method static StaffActionKind DeleteComment()
 * @method static StaffActionKind AnswerAppeal()
 * @method static StaffActionKind ImpersonateUser()
 * @method static StaffActionKind UpdateUser()
 * @method static StaffActionKind SendPasswordReset()
 * @method static StaffActionKind GrantAchievement()
 * @method static StaffActionKind RevokeAchievement()
 * @method static StaffActionKind RemoveUserImage()
 * @method static StaffActionKind CreateContent()
 * @method static StaffActionKind UpdateContent()
 * @method static StaffActionKind DeleteContent()
 * @method static StaffActionKind ReorderContent()
 * @method static StaffActionKind CreateAppStoreEvent()
 * @method static StaffActionKind ApplyReconciliationImpact()
 */
final class StaffActionKind extends Enum
{
    const int GrantRole                = 0;
    const int RemoveRole               = 1;
    const int SuspendRoles             = 2;
    const int ReinstateRoles           = 3;
    const int DeleteFeedMessage        = 4;
    const int DeleteRating             = 5;
    const int DeleteParentalGuideEntry = 6;
    const int MarkCommunityPick        = 7;
    const int RemoveCommunityPick      = 8;
    const int IssueTimeout             = 9;
    const int RevokeTimeout            = 10;
    const int AcceptSuggestion         = 11;
    const int DismissSuggestion        = 12;
    const int RevertChange             = 13;
    const int LockField                = 14;
    const int ReleaseLock              = 15;
    const int ApproveChange            = 16;
    const int RejectChange             = 17;
    const int ResetContributorTier     = 18;
    const int RollbackUser             = 19;
    const int FreezeUser               = 20;
    const int ScheduleDelete           = 21;
    const int CancelDelete             = 22;
    const int DeleteTitle              = 23;
    const int RestoreTitle             = 24;
    const int ScheduleMerge            = 25;
    const int CancelMerge              = 26;
    const int MergeTitle               = 27;
    const int UndoMerge                = 28;
    const int ImportLyrics             = 29;
    const int ShowLyrics               = 30;
    const int HideLyrics               = 31;
    const int DeleteLyrics             = 32;
    const int DismissReport            = 33;
    const int DeleteComment            = 34;
    const int AnswerAppeal             = 35;
    const int ImpersonateUser          = 36;
    const int UpdateUser               = 37;
    const int SendPasswordReset        = 38;
    const int GrantAchievement         = 39;
    const int RevokeAchievement        = 40;
    const int RemoveUserImage          = 41;
    const int CreateContent            = 42;
    const int UpdateContent            = 43;
    const int DeleteContent            = 44;
    const int ReorderContent           = 45;
    const int CreateAppStoreEvent      = 46;
    const int ApplyReconciliationImpact = 47;
}
