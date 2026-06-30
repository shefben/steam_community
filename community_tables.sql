-- auto-generated definition
create table friends_friendslist
(
    UniqueID                  int auto_increment
        primary key,
    friendRegistryID          int      null,
    friendsaccountID          int      null,
    relationship              int      null,
    friend_date               datetime null,
    notification_showingame   smallint null,
    notification_showonline   smallint null,
    notification_sendmobile   smallint null,
    notification_showmessages smallint null,
    sounds_showingame         smallint null,
    sounds_showonline         smallint null,
    sounds_showmessages       smallint null,
    constraint friendRegistryID
        unique (friendRegistryID,
                friendsaccountID),
    constraint friends_friendslist_ibfk_1
        foreign key (friendRegistryID) references friends_registry (accountID),
    constraint friends_friendslist_ibfk_2
        foreign key (friendsaccountID) references friends_registry (accountID)
);

create index friendsaccountID
    on friends_friendslist (friendsaccountID);

-- auto-generated definition
create table friends_group_members
(
    UniqueID                int auto_increment
        primary key,
    GroupID                 int null,
    friendRegistryID        int null,
    relation                int null,
    inviterfriendRegistryID int null,
    constraint friends_group_members_ibfk_1
        foreign key (GroupID) references friends_groups (UniqueID),
    constraint friends_group_members_ibfk_2
        foreign key (friendRegistryID) references friends_registry (accountID)
);

create index GroupID
    on friends_group_members (GroupID);

create index friendRegistryID
    on friends_group_members (friendRegistryID);

-- auto-generated definition
create table friends_groups
(
    UniqueID              int auto_increment
        primary key,
    owner_accountID       int           null,
    name                  varchar(256)  null,
    abbreviated_name      varchar(256)  null,
    url                   varchar(256)  null,
    avatar                varchar(256)  null,
    description           varchar(1024) null,
    is_public             smallint      null,
    associated_chatid     int           null,
    creationdate          datetime      null,
    player_otw            int           null,
    owner_permissions     int           null,
    moderator_permissions int           null,
    member_permissions    int           null,
    default_permissions   int           null,
    headLine              varchar(255)  null,
    summary               varchar(512)  null,
    country               varchar(128)  null,
    state                 varchar(128)  null,
    city                  varchar(200)  null,
    website_title1        varchar(255)  null,
    website_url1          varchar(255)  null,
    website_title2        varchar(255)  null,
    website_url2          varchar(255)  null,
    website_title3        varchar(255)  null,
    website_url3          varchar(255)  null,
    is_official            int           null,
    constraint abbreviated_name
        unique (abbreviated_name),
    constraint name
        unique (name),
    constraint url
        unique (url),
    constraint friends_groups_ibfk_1
        foreign key (owner_accountID) references friends_registry (accountID),
    constraint friends_groups_ibfk_2
        foreign key (associated_chatid) references chatrooms_registry (UniqueID)
);

create index associated_chatid
    on friends_groups (associated_chatid);

create index owner_accountID
    on friends_groups (owner_accountID);


-- auto-generated definition
create table friends_registry
(
    UniqueID          int          null,
    accountID         int          not null
        primary key,
    nickname          varchar(100) null,
    status            int          null,
    primary_clanID    int          null,
    primary_groupID   int          null,
    currently_playing int          null,
    last_login        datetime     null,
    last_logoff       datetime     null,
    constraint friends_registry_ibfk_1
        foreign key (primary_clanID) references community_clanregistry (UniqueID),
    constraint friends_registry_ibfk_2
        foreign key (primary_groupID) references friends_groups (UniqueID),
    constraint friends_registry_ibfk_3
        foreign key (accountID) references userregistry (UniqueID),
    constraint friends_registry_ibfk_4
        foreign key (currently_playing) references friends_play_history (UniqueID)
);

create index currently_playing
    on friends_registry (currently_playing);

create index primary_clanID
    on friends_registry (primary_clanID);

create index primary_groupID
    on friends_registry (primary_groupID);

-- auto-generated definition
create table community_profile
(
    UniqueID            int auto_increment
        primary key,
    friendRegistryID    int          null,
    real_name           varchar(255) null,
    headLine            varchar(255) null,
    summary             varchar(512) null,
    profile_url         varchar(255) null,
    country             varchar(128) null,
    state               varchar(128) null,
    city                varchar(200) null,
    website_title1      varchar(255) null,
    website_url1        varchar(255) null,
    website_title2      varchar(255) null,
    website_url2        varchar(255) null,
    website_title3      varchar(255) null,
    website_url3        varchar(255) null,
    avatarID            varchar(255) null,
    profile_visibility  int          null,
    comment_permissions int          null,
    onetime_pass        varchar(17)  null,
    welcome             tinyint(1)   null,
    facebook_name       varchar(200) null,
    facebookID          int          null,
    constraint friendRegistryID
        unique (friendRegistryID),
    constraint profile_url
        unique (profile_url),
    constraint community_profile_ibfk_1
        foreign key (friendRegistryID) references friends_registry (accountID)
);

-- auto-generated definition
create table chatrooms_registry
(
    UniqueID              int auto_increment
        primary key,
    chatroom_type         int          null,
    owner_accountID       int          null,
    groupID               int          null,
    appID                 int          null,
    chatroom_name         varchar(255) null,
    datetime              datetime     null,
    message               varchar(255) null,
    servermessage         int          null,
    chatroom_flags        int          null,
    owner_permissions     int          null,
    moderator_permissions int          null,
    member_permissions    int          null,
    default_permissions   int          null,
    maxmembers            int          null,
    locked                int          null,
    metadata_info         varchar(255) null,
    current_usercount     int          null,
    constraint chatroom_name
        unique (chatroom_name,
                appID),
    constraint chatrooms_registry_ibfk_1
        foreign key (owner_accountID) references friends_registry (accountID),
    constraint chatrooms_registry_ibfk_2
        foreign key (groupID) references friends_groups (UniqueID)
);

create index groupID
    on chatrooms_registry (groupID);

create index owner_accountID
    on chatrooms_registry (owner_accountID);

-- auto-generated definition
create table chatroom_members
(
    UniqueID          int auto_increment
        primary key,
    chatRoomID        int null,
    friendRegistryID  int null,
    relationship      int null,
    inviterAccountID  int null,
    memberRankDetails int null,
    constraint chatRoomID
        unique (chatRoomID,
                friendRegistryID),
    constraint chatroom_members_ibfk_1
        foreign key (chatRoomID) references chatrooms_registry (UniqueID),
    constraint chatroom_members_ibfk_2
        foreign key (friendRegistryID) references friends_registry (accountID),
    constraint chatroom_members_ibfk_3
        foreign key (inviterAccountID) references friends_registry (accountID)
);

create index friendRegistryID
    on chatroom_members (friendRegistryID);

create index inviterAccountID
    on chatroom_members (inviterAccountID);

-- auto-generated definition
create table community_violation_reports
(
    UniqueID           int auto_increment
        primary key,
    reportingUserID    varchar(64)                        null,
    pageTypeReported   enum('Group','Player','Event')     not null,
    typeID             varchar(64)                        not null,
    violationType      tinyint                            not null comment '1=User misconduct, 2=Offensive imagery, 3=Offensive text',
    problemDescription text                               null,
    created_at         timestamp default CURRENT_TIMESTAMP not null
);




