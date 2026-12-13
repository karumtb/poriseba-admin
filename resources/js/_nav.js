import {
  cilSpeedometer,
  cilUser,
  cilSettings,
  cilBank,
  cilBriefcase,
  cilClipboard,
  cilLibraryAdd,
  cilCash,
  cilMedicalCross,
  cilHome,
} from '@coreui/icons';

export default function getNav(user) {
  const role = user?.role?.toLowerCase();

  const isAdmin = role === 'admin';

  const canViewRequests = ['admin', 'hospital', 'hiring_agency'].includes(role);

  return [
    // Dashboard - All users
    {
      component: 'CNavItem',
      name: 'Dashboard',
      to: '/dashboard',
      icon: cilSpeedometer,
    },

    // Patient Management - All users
    {
      component: 'CNavItem',
      name: 'Patient Management',
      icon: cilMedicalCross,
      items: [
        {
          component: 'CNavItem',
          name: 'Patient Onboarding',
          to: '/patient/onboarding',
          icon: cilBank,
        },
      ],
    },

    // User Management - Admin Only
    ...(isAdmin
      ? [
          {
            component: 'CNavGroup',
            name: 'User',
            icon: cilUser,
            items: [
              {
                component: 'CNavItem',
                name: 'Institute',
                to: '/user/institute',
                icon: cilBank,
              },
              {
                component: 'CNavItem',
                name: 'Hiring Organization',
                to: '/user/hospital',
                icon: cilBriefcase,
              },
              {
                component: 'CNavItem',
                name: 'Staff',
                to: '/user/staff',
                icon: cilUser,
              },
            ],
          },
        ]
      : []),

    // Manpower - Admin Only
    ...(isAdmin
      ? [
          {
            component: 'CNavItem',
            name: 'Manpower',
            to: '/enrolment',
            icon: cilClipboard,
          },
        ]
      : []),

    // Caregiver Request and Placement Request
    // Admin, Hospital and Hiring Agency
    ...(canViewRequests
      ? [
          {
            component: 'CNavItem',
            name: 'Caregiver Request',
            to: '/caregiver-request',
            icon: cilClipboard,
          },
          {
            component: 'CNavItem',
            name: 'Placement Request',
            to: '/placement-request',
            icon: cilLibraryAdd,
          },
        ]
      : []),

    // Subscription Plan - Admin Only
    ...(isAdmin
      ? [
          {
            component: 'CNavItem',
            name: 'Subscription Plan',
            to: '/subscription-plan',
            icon: cilCash,
          },
        ]
      : []),

    // Settings - All users
    {
      component: 'CNavItem',
      name: 'Setting',
      to: '/setting',
      icon: cilSettings,
    },
  ];
}
